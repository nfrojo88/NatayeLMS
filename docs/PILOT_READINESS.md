# Nataye LMS — Pilot Readiness

What has to be in place before a pilot with one real school. Three parts:

1. Data retention and consent policy (**draft, needs sign-off**)
2. Backup and restore runbook (commands tested on the development setup)
3. Production deployment checklist

---

## 1. Data retention and consent policy (draft)

> **Status: Proposed.** These are build defaults so the pilot can be planned. The school and a legal adviser must confirm them before real student data is entered. Check the data protection law that applies to the school (for example, Ethiopia's Personal Data Protection Proclamation of 2024) and the ministry's rules on school records.

### Roles
- **The school** decides what data is collected and why (data controller). It names one person responsible for data protection.
- **The platform operator** stores and processes the data only to run Nataye LMS for the school (data processor), under a written agreement.

### What is collected and why
| Data | Why | Who can see it |
|------|-----|----------------|
| Student identity (name, admission number, date of birth, gender, photo if added) | School records, enrollment | Staff with `students.view`; the student; verified guardians |
| Guardian contact details | Contact and parent portal access | Staff with `students.view` / `guardians.manage` |
| Enrollment, timetable, attendance | Running classes, safeguarding | Teachers of the class; staff with school-wide permissions; the student; verified guardians |
| Coursework, marks, results, report cards | Teaching and official results | Teachers of the class; approvers; the student once released; guardians with academic access |
| Audit log (who changed what, IP address, browser) | Accountability for sensitive changes | Staff with `school.audit.view` |

Nothing else is collected. Nataye LMS has no advertising, no tracking scripts, and no third-party fonts or analytics.

### Consent
- **Parents/guardians** are told, at enrollment, what the school stores in Nataye LMS and why (a short notice to be written by the school). Where the law requires consent for processing a minor's data, the school collects it and keeps a record.
- **Parent portal access** is given only after staff verify the relationship (already enforced). A guardian's academic access and notifications can be switched off per link.
- **Students** under the school's chosen age see only their own data. Messages between staff and verified guardians are off until the school turns them on (Decision #68); students never take part.

### Retention (proposed defaults)
| Record | Keep for | Then |
|--------|----------|------|
| Report cards and published term results | Permanently, as the official academic record (or as the ministry requires) | — |
| Enrollment history and student identity | While enrolled, then **10 years** after leaving | Archive, then delete or anonymise |
| Attendance records | Current year + **5 years** | Delete |
| Assignment submissions and uploaded files | Current year + **1 year** | Delete files; keep the grade |
| Quiz answers | Current year + **1 year** | Delete answers; keep the mark |
| In-app notifications | **12 months** | Delete |
| Records of who opened an announcement | **12 months** | Delete |
| Parent–teacher meeting times and bookings (with the parent's note) | **12 months** after the meeting | Delete |
| Audit log | **7 years** | Delete |
| Staff accounts | While employed + **1 year** | Deactivate, then delete personal details |
| Backups | **35 days** (rolling) | Overwritten |

The periods in the rows for attendance, submissions, quiz answers, notifications and the audit log are applied by **`php artisan nataye:retention`** (periods in `config/retention.php`, Decision #73):

```bash
php artisan nataye:retention          # report only: what is past its period, per record type
php artisan nataye:retention --apply  # delete it (take a backup first)
```

It is **not scheduled**: run it by hand at year end, once this policy is signed off. Grades, marks, results and report cards are never removed by it. Enrollment history, student identity and staff accounts are still handled by hand.

### Rights requests
A parent (or an adult student) can ask to see, correct, or delete their data. The school's data protection contact handles the request within 30 days. For a request to **see** the data, staff with `students.manage` use **Download data (JSON)** on the student's page: one file with the student's details, account, guardians, enrollments, attendance, submissions (file names, not the files), quiz attempts, marks, results and report cards. Each download is recorded in the audit log (Decision #74). Official records (results, report cards) are corrected, not deleted, and the correction is audited.

### Breach response
If personal data may have been exposed: contain it (revoke sessions, rotate keys; each person can also sign out their other devices and mobile app tokens under **My account**), tell the school's data protection contact **within 24 hours**, assess who is affected, and notify affected families and the authority as the law requires. Record what happened and what was changed.

---

## 2. Backup and restore runbook

What must be backed up:
1. **The MySQL database** (all schools in one database).
2. **Private files**: `storage/app/private` (uploaded lesson files, submissions, report-card PDFs). On S3-compatible storage, use the bucket's versioning and replication instead.
3. **The `.env` file** (above all `APP_KEY`: without it, encrypted values and sessions cannot be read). Keep it in a password manager or secret store, **not** with the database dumps.

### Daily backup

```bash
#!/usr/bin/env bash
# /usr/local/bin/nataye-backup — run daily from cron as a user that can read the app.
set -euo pipefail
APP=/var/www/nataye
DEST=/var/backups/nataye
STAMP=$(date +%Y%m%d-%H%M)
mkdir -p "$DEST"

# Database: consistent snapshot without locking InnoDB tables.
# MYSQL_PWD (or a ~/.my.cnf with mode 600) holds the backup user's password.
mysqldump --single-transaction --routines --triggers --no-tablespaces \
  -h 127.0.0.1 -u nataye_backup nataye_lms | gzip > "$DEST/db-$STAMP.sql.gz"

# Private files.
tar -czf "$DEST/files-$STAMP.tar.gz" -C "$APP/storage/app" private

# Keep 35 days.
find "$DEST" -name '*.gz' -mtime +35 -delete
```

Cron entry: `15 2 * * * /usr/local/bin/nataye-backup >> /var/log/nataye-backup.log 2>&1`

The backup MySQL user needs `SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT` on the database. Copy the files **off the server** every day (another region or provider), encrypted (for example with `restic` or `gpg`).

### Restore

1. Put the site in maintenance mode: `php artisan down`
2. Stop queue workers: `php artisan queue:restart` (and stop the supervisor program).
3. Restore the database into an **empty** database:
   ```bash
   mysql -u root -e "CREATE DATABASE nataye_lms_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   gunzip -c db-YYYYMMDD-HHMM.sql.gz | mysql -u root nataye_lms_restore
   ```
   Check it (`SELECT COUNT(*) FROM students;` and so on), then point `DB_DATABASE` at it or rename the databases.
4. Restore files: `tar -xzf files-YYYYMMDD-HHMM.tar.gz -C /var/www/nataye/storage/app`
5. Restore `.env` with the **same `APP_KEY`**.
6. `php artisan migrate --force` (applies anything newer than the backup), `php artisan config:cache`, `php artisan up`, restart workers.

**Test a restore every month** on a separate server and write down how long it took. The commands above were checked on the development setup: a dump restored into a fresh database with matching row counts, and the files archive extracted with its `schools/{id}/…` folders.

---

## 3. Production deployment checklist

### Server
- [ ] PHP 8.3+ with `pdo_mysql`, `mbstring`, `intl`, `xml`/`dom`, `gd` (for images in PDFs), OPcache on
- [ ] MySQL 8 (InnoDB, `utf8mb4`), its own user with rights on one database only, no remote root
- [ ] Nginx/Apache serving `public/` only; HTTPS with automatic certificate renewal; HTTP redirects to HTTPS
- [ ] Firewall: only 80/443 (and SSH from known addresses) open
- [ ] Server time in UTC; each school's time zone is set in its settings

### Application
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, a fresh `APP_KEY` stored safely
- [ ] `APP_URL` is the real HTTPS address (links in emails and signed download links use it)
- [ ] `SESSION_SECURE_COOKIE=true`; sessions in the **database** (My account lists signed-in devices only with the database driver)
- [ ] Served over HTTPS so the security headers include HSTS (Decision #72); if a CDN or proxy adds its own Content-Security-Policy, keep YouTube (`www.youtube-nocookie.com`) allowed in frames
- [ ] School admins and platform admins have **two-step sign-in** turned on (My account); consider requiring it for all staff in the school's settings (Decision #71)
- [ ] `QUEUE_CONNECTION=database` (or `redis`) with a **supervised worker** (`php artisan queue:work --tries=3`); without it, imports, notifications, emails and report cards never run
- [ ] The **scheduler** runs every minute (`* * * * * php /path/to/artisan schedule:run`); it removes expired API tokens daily and sends the evening-before test reminders every hour (from 16:00 school time)
- [ ] PHP `upload_max_filesize` and `post_max_size` allow video uploads (e.g. `512M`), and the web server's body limit matches (nginx `client_max_body_size 512m`)
- [ ] `/api/*` is served over **HTTPS only**; API tokens are bearer secrets
- [ ] Real SMTP settings (`MAIL_MAILER=smtp`, sender address on the school's or platform's domain, SPF/DKIM set)
- [ ] `storage/` and `bootstrap/cache/` writable by the web user only; `storage/app/private` **not** web-accessible
- [ ] `/sw.js` is served with `Cache-Control: no-cache` (so a new version of the service worker reaches phones at once) and `/manifest.webmanifest` as `application/manifest+json`; the site must be on HTTPS for phones to install it (Decision #85)
- [ ] Deploy steps: `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan db:seed --class=AccessSeeder --force`, `php artisan config:cache route:cache view:cache`, `php artisan queue:restart`
- [ ] Create the first platform admin: `php artisan nataye:platform-admin you@example.com --name="…"`
- [ ] **Never** run `LocalDemoSeeder` or `migrate:fresh` in production (the demo seeder only runs with `APP_ENV=local`)

### Operations
- [ ] Daily backups running, copied off the server, a restore tested (section 2)
- [ ] Error logs watched (`storage/logs`, or an error tracker; still to choose, see Build Plan Phase 0)
- [ ] Failed jobs checked: `php artisan queue:failed`
- [ ] Uptime check on the login page
- [ ] Log rotation for `storage/logs`

### Before the school starts
- [ ] Data retention and consent policy signed off (section 1), privacy notice given to families; `config/retention.php` matches the signed-off periods
- [ ] Data processing agreement with the school signed
- [ ] School onboarded; admin invited; settings, year, terms, grading scale checked; the year's **holidays and closures entered in the calendar**
- [ ] Staff and students imported from CSV; guardian links verified
- [ ] One full test cycle with test accounts: attendance → assignment → test → results approval → report card → parent view
- [ ] A named contact at the school for support and data requests
