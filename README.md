# Nataye LMS

**Nataye LMS** is a multi-school Learning Management System for **primary and secondary schools**. It supports both **online learning** and **physical classroom learning** in one platform, and serves students, teachers, school administrators, and parents.

It is part of the **Nataye Education** family (with the Nataye Smart Education System and Nataye EduTube).

> **Status:** Phases 1–5 built: school isolation, sign-in, roles and permissions, onboarding, staff, academic structure, students and guardians, enrollment, timetables, CSV imports, attendance, courses and lessons, announcements and notifications, assignments, tests and online quizzes, grading scales, term results with approval, PDF report cards, the parent portal, email notification settings, and school reports with CSV/PDF export. Phases 6–11 added the video library, a mobile API, Amharic, student photos, campuses, Docker, teacher–parent messages, two-step sign-in, data retention tools, a school calendar, account help for admins, weekly timetables for students, teachers and parents, and a daily overview (today's classes, work due, a teacher's to-do list). Next: a pilot with one school (see [Pilot Readiness](docs/PILOT_READINESS.md)). See the [Build Plan](docs/BUILD_PLAN.md).

---

## Documentation

| Document | Purpose |
|----------|---------|
| [Master Blueprint](docs/NATAYE_MASTER_BLUEPRINT.md) | Full Nataye product vision, LMS business rules, and database design |
| [Build Plan](docs/BUILD_PLAN.md) | Phased, step-by-step plan for building Nataye LMS |
| [Decision Log](docs/DECISIONS.md) | Confirmed and proposed decisions, with dates and owners |
| [Pilot Readiness](docs/PILOT_READINESS.md) | Draft data retention and consent policy, backup and restore runbook, production checklist |

### Screenshots

![Nataye LMS on a computer](docs/screenshots/tour-desktop.png)

![Nataye LMS on phones](docs/screenshots/tour-phone.png)

---

## Key Capabilities

- **Multiple schools on one platform**, with strict data isolation between schools
- **School setup:** academic years, terms, grades, sections, subjects, campuses, school logo, school calendar (holidays, closures, exams, events)
- **Student information:** admissions, enrollment, guardians, status history, photos
- **Teaching & learning:** courses, modules, lessons, resources, progress tracking
- **Attendance:** per class session, with an audited correction workflow
- **Assignments:** submissions, grading, feedback, release controls
- **Exams & grading:** online quizzes and physical exams, configurable grading scales, report cards
- **Parent portal:** verified guardians see only their own children's permitted records
- **Communication:** school and class announcements, teacher–parent messages with reporting (optional per school), in-app and email notifications
- **Reports:** enrollment, attendance, performance, and audit
- **Video library:** YouTube links or uploaded videos, by subject and grade, with moderation and watch progress; videos can be lessons
- **Mobile API:** token-based REST API (`/api/v1`) for student and parent apps
- **Languages:** English and Amharic (አማርኛ), chosen per user with a school-wide default
- **Security and privacy:** My account page (password, devices, app tokens), optional two-step sign-in that a school can require for staff, security headers, a data retention command, and a per-student data download for families' requests

## User Roles

| Role | Access |
|------|--------|
| Platform Super Admin | Manages the platform and school accounts |
| School Admin | Manages one school and its configuration |
| Registrar | Student records, admissions, enrollment |
| Academic Director | Academic structure, results approval |
| Teacher | Assigned classes: lessons, attendance, assignments, grading |
| Accountant | School fees: charges, payments, receipts, who owes |
| Student | Own classes, content, submissions, and released results |
| Parent / Guardian | Verified linked children only |

All permissions are enforced on the server through policies, not only hidden in the UI.

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.3+, Laravel 13, Laravel Fortify (authentication) |
| Database | MySQL 8+ (InnoDB, `utf8mb4`) |
| Frontend | Blade + Tailwind CSS 4 (Vite); Livewire available |
| Testing | PHPUnit on MySQL; Laravel Pint for code style |
| CI | GitHub Actions (`.github/workflows/ci.yml`) |

---

## Getting Started

### Quick start with Docker

```bash
docker compose up        # first run builds the image, installs everything and seeds demo data
```

Open http://localhost:8000 (demo logins below). The stack runs the app, a queue worker, the scheduler and MySQL 8.4 (on host port 3307, user `nataye` / `secret`). The code is mounted, so edits show up at once. Run tests with `docker compose exec app php artisan test`. `docker compose down -v` deletes the database.

### Prerequisites (without Docker)
- PHP 8.3+ with `pdo_mysql`, `mbstring`, `intl`, `xml`, `gd` (dompdf needs `dom` for report cards; `gd` resizes photos)
- Composer 2
- Node.js 22+ and npm
- MySQL 8+

### Installation

```bash
git clone https://github.com/nfrojo88/NatayeLMS.git
cd NatayeLMS

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

Create the databases (one for the app, one for tests) and a user:

```sql
CREATE DATABASE nataye_lms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE nataye_lms_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nataye'@'127.0.0.1' IDENTIFIED BY 'choose-a-password';
GRANT ALL ON nataye_lms.* TO 'nataye'@'127.0.0.1';
GRANT ALL ON nataye_lms_test.* TO 'nataye'@'127.0.0.1';
```

Put the password in `DB_PASSWORD` in `.env`, then:

```bash
php artisan migrate --seed
php artisan serve
php artisan queue:work   # in a second terminal; processes imports, notifications, emails and report-card PDFs
```

Open `http://localhost:8000`.

### Local demo accounts

With `APP_ENV=local`, seeding also creates sample accounts (password: `password`). They are never created in other environments.

| Email | Role |
|-------|------|
| `platform@nataye.test` | Platform Super Admin |
| `admin@nataye.test` | School Admin, Nataye Demo School |
| `registrar@nataye.test` | Registrar, Nataye Demo School (also reviews online applications; the public page is `/apply/nataye-demo-school`) |
| `accountant@nataye.test` | Accountant, Nataye Demo School (school fees) |
| `teacher@nataye.test` | Teacher, Nataye Demo School |
| `teacher2@nataye.test` | Second teacher with no classes of their own, for cover lessons |
| `student@nataye.test` | Student (Abel Tesfaye, Grade 1 A) |
| `parent@nataye.test` | Parent of Abel (verified guardian; sees Abel under "My children") |

The demo school has a current 2026/27 year, Grade 1 sections A and B, four subjects taught by the demo teacher, a weekday timetable, four enrolled students with guardians, a published Mathematics course with lessons, yesterday's attendance, a welcome announcement, an A–F grading scale, a published Mathematics assignment, a graded test, an open online quiz, draft term results and a short demo video (in the library and as a video lesson).

After pulling a version that adds permissions, re-run `php artisan db:seed --class=AccessSeeder` so existing roles get them.

Video uploads can be up to 500 MB. PHP's own limits are lower by default: raise `upload_max_filesize` and `post_max_size` in php.ini (for example to `512M`) to upload large videos.

With `MAIL_MAILER=log`, invitation emails are written to `storage/logs/laravel.log`.

### First platform admin (production)

```bash
php artisan migrate --force
php artisan db:seed --class=AccessSeeder --force
php artisan nataye:platform-admin you@example.com --name="Your Name"
```

The command prints a link for choosing a password.

### Data retention

```bash
php artisan nataye:retention          # shows what is past its retention period; deletes nothing
php artisan nataye:retention --apply  # deletes it (take a backup first)
```

Periods are in `config/retention.php` (see [Pilot Readiness §1](docs/PILOT_READINESS.md)).

### Mobile API

```bash
# Sign in: returns a token for this device (valid 30 days)
curl -X POST http://localhost:8000/api/v1/auth/token -H "Accept: application/json" \
     -d email=student@nataye.test -d password=password -d device_name="My phone"

# Then send it with every request
curl http://localhost:8000/api/v1/student/courses -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

Users in more than one school add `X-School-Id: <id>` (the ids are in `GET /api/v1/me`). Routes are listed with `php artisan route:list --path=api`.

Parents get a child's school fees with `GET /api/v1/children/{id}/fees`: bills with their state (`paid`, `part_paid`, `unpaid`, `overdue`), payments with receipt links, what is owed and how to pay.

**Nataye Academy in the app** (`/api/v1/academy`):

| Endpoint | What it does |
|---|---|
| `GET /academy` | Access, current subscription, plans the user can buy, payment details, their requests |
| `POST /academy/redeem` | Use a card code (`code`; parents add `student_user_id`) |
| `POST /academy/requests` | Ask Nataye to activate after paying (`academy_plan_id`, `phone`, `payment_reference`) |
| `GET /academy/courses`, `/courses/{id}` | Courses with progress; lessons with `is_open` and `is_done` |
| `GET /academy/lessons/{id}`, `/stream`; `POST …/complete` | Notes, video (YouTube id or stream URL), mark done |
| `GET /academy/practice`, `/practice/{id}`; `POST …/start` | Question sets, best scores; start or resume an attempt |
| `GET /academy/attempts/{id}`; `POST …/answer`, `…/submit` | Topic practice answers one at a time; timed papers are submitted whole |
| `GET /academy/progress` (`?child=`), `/mistakes`; `POST /mistakes/{question}` | Progress (parents: a child's), mistakes and retries |
| `GET /academy/plan`, `PUT /academy/plan` | Students: exam countdown, weekly goal, streak, next lesson and practice set |
| `GET /academy/certificates` | Certificates (parents: also their children's), each with a public `check_url` |

Locked content answers **402** with `"code": "subscription_required"`, so the app can show the subscribe screen. Right answers are only sent once they may be seen.

### Languages

English and Amharic are built in. Use the switcher in the header (or on the sign-in page); a School Admin sets the school's default under Settings. Translations live in `lang/am.json` (English phrase → Amharic) and `lang/am/*.php` (sign-in, password and validation messages). To translate a new phrase, wrap it in `__('…')` and add it to `lang/am.json`; `LocalizationTest` fails if one is missing. Amharic text needs a font with Ethiopic script (Noto Sans Ethiopic, Nyala); phones and recent Windows/macOS/Linux have one.

### Running tests and code style

```bash
composer test     # PHPUnit against the nataye_lms_test MySQL database
composer lint     # Pint, check only
composer format   # Pint, fix
```

---

## Project Structure

```
app/
├── Domains/
│   ├── Tenancy/     # School, Campus, SchoolMembership, CurrentSchool, BelongsToSchool, school middleware
│   ├── Access/      # Roles, permissions, PermissionRegistry, SystemRoles, invitations, policies
│   ├── Identity/    # User status, active-account middleware
│   ├── People/      # Students, guardians, staff profiles, admission and status history
│   ├── Academics/   # Years, terms, levels, grades, sections, subjects, offerings, enrollment, promotion
│   ├── Timetable/   # Section timetables with teacher/room/section clash checks
│   ├── Imports/     # Queued CSV imports for students and staff
│   ├── Attendance/  # Registers, marks, approval and correction history
│   ├── Learning/    # Courses, modules, lessons, files, student progress
│   ├── Communication/ # Announcements, audiences, in-app and email notifications
│   ├── Assignments/ # Assignments, submissions and files, grading and release
│   ├── Assessments/ # Tests, exams, online quizzes, questions, attempts, marks
│   ├── Grading/     # Grading scales, term results workflow, report cards (queued PDFs)
│   ├── ParentPortal/ # Which verified children a parent may see
│   ├── Reporting/   # School reports, shown on screen or exported as CSV/PDF
│   ├── Localization/ # Supported languages and how one is chosen (web and API)
│   ├── Video/       # EduTube video library: videos, metadata, reports, watch progress
│   └── Audit/       # AuditLog, AuditLogger, Auditable trait
├── Http/            # Controllers (Platform/, School/, Learn/, Family/, Api/V1/)
└── Models/User.php
database/
├── migrations/      # Ordered by group, see Build Plan §5
├── factories/
└── seeders/         # AccessSeeder (always), LocalDemoSeeder (local only)
docs/                # Blueprint, Build Plan, Decision Log, Pilot Readiness
tests/
├── Feature/         # Tenancy, Auth, Platform, School, Academics, Students, Imports, Classroom, Learning, Communication, Assessment, ParentPortal, Reporting, Api
└── Unit/
```

### How school data is kept apart

Every school-owned model uses the `BelongsToSchool` trait. Reads are limited to the current school, `school_id` is filled in automatically, and writing another school's record is refused. With no current school set, school data cannot be read at all. Code that must work across schools (the platform admin area) opts out explicitly with `acrossSchools()`.

---

## Roadmap

| Phase | Focus |
|-------|-------|
| 0 | Project setup, CI ✅ |
| 1 | Tenancy, authentication, roles, school onboarding ✅ |
| 2 | Students, guardians, staff, academic structure, enrollment, timetables ✅ |
| 3 | Attendance, courses and lessons, announcements ✅ |
| 4 | Assignments, exams, grading, report cards ✅ |
| 5 | Parent portal, notifications, reports, pilot readiness ✅ |
| 6 | Video library ✅, mobile API ✅, Amharic ✅ (SMS/push and AI tutor postponed) |
| 7 | Pilot completion ✅: isolation sweep, school time zone, photos and logo, campuses, Docker, Amharic teacher pages |
| 8 | Messaging and full Amharic ✅: teacher–parent messages with reporting, Amharic admin pages and messages |
| 9 | Security and data care ✅: My account, two-step sign-in, security headers, retention command, student data download |
| 10 | School calendar and account help ✅: holidays that stop attendance, "Coming up" on the dashboard, correcting emails and resetting two-step sign-in |
| 11 | Timetables and stricter security ✅: weekly timetables for students, teachers and parents, guardian account help, no inline JavaScript |
| 12 | Daily overview ✅: today's classes and work due for students and parents, a to-do list for teachers |
| 13 | Guardian management ✅: all guardians in one list, verify many links at once, edit details and what each guardian may do |
| 14 | Absence notes ✅: parents report absences, the school accepts them, and the absences are marked excused |
| 15 | Live lessons ✅: teachers schedule online or in-room lessons, students get a join button when it starts |
| 16 | Brand interface refresh ✅: Nataye brand look, sidebar navigation, dark theme, new sign-in and dashboard, branded error pages |
| 17 | Quick search ✅: find any student, parent, staff member, class or section from the top bar |
| 18 | Install on phones ✅: add Nataye to a phone's home screen like an app, with an offline page |
| 19 | Announcement read receipts ✅: see which parents, students and staff have read a notice, and who to call |
| 20 | Printable paper sheets ✅: attendance registers, class lists and mark sheets for days without internet or power |
| 21 | Data checks ✅: gaps in the school's records (missing teachers, guardians, timetables, sign-ins) with links to fix them |
| 22 | Students to follow up ✅: students often absent, late or missing work, for teachers and the school to act on early |
| 23 | Parent–teacher meetings ✅: teachers offer times, parents book and cancel from their phone |
| 24 | Learning progress ✅: teachers see who finished each online lesson; parents see their child's progress |
| 25 | Class diary ✅: what each class covered and the homework, so students who were away can catch up |
| 26 | Homeroom teachers ✅: one class teacher per section who sees every subject and is the families' first contact |
| 27 | Report card comments ✅: a conduct grade and the class teacher's comment on every term report card |
| 28 | Rank in class ✅: optional "2 of 42" rank on report cards, switched on in school settings |
| 29 | Year-end results ✅: yearly average, pass mark and promoted / repeats decisions |
| 30 | Student transcript ✅: a printable record of every year's results for transfers |
| 31 | Test and exam schedule ✅: coming tests for students and parents, a printable timetable, same-day warnings |
| 32 | Test notifications ✅: told when a test is scheduled, moved or postponed, and reminded the evening before |
| 33 | Student ID cards ✅: printable bank-card-size cards for a class or one student, with photo and QR code |
| 34 | Behaviour notes ✅: teachers record praise and concerns; families see the ones shared with them |
| 35 | Cover lessons ✅: record a teacher who is away, choose free teachers to cover, print the day's cover sheet |
| 36 | Health information ✅: parents record allergies and what to do in an emergency; teachers see a mark on the register |
| 37 | Permission slips ✅: parents say yes or no to trips online; staff see answers, remind and print the list |
| 38 | Pickup and early leave ✅: parents list who may collect their child; staff record early departures and families are told |
| 39 | School library ✅: book catalogue, lending and returns, overdue reminders; students and parents see borrowed books |
| 40 | Clubs and activities ✅: clubs with teacher leaders; students join online; leaders send notices to members and families |
| 41 | School transport ✅: bus routes, stops and times; families see their child's bus and get late-bus messages |
| 42 | Staff leave requests ✅: staff ask for leave online; approved teacher leave goes straight to cover lessons |
| 43 | Visitor log ✅: reception signs visitors in and out; the person being visited is told; who is on site now |
| 44 | Room bookings ✅: staff book the lab, hall or computer room; clashes with lessons and other bookings are refused |
| 45 | Nataye Academy ✅: Nataye's own exam courses and videos, opened by school or family subscriptions, payment requests and access codes |
| 46 | National exam practice ✅: practice by topic with explanations, timed mock exams and past papers, scores and review |
| 47 | Academy progress ✅: progress for students and parents, a "my mistakes" review, Nataye's overview and renewal reminders |
| 48 | Academy in the mobile API ✅: subscriptions and codes, courses and video lessons, exam practice, progress and mistakes for the phone app |
| 49 | Exam countdown and study plan ✅: days to the national exam, a weekly goal, a study streak and what to study next |
| 50 | Course certificates ✅: a printable certificate for finishing a course, with a public page to check its code |
| 51 | School fees ✅: fees per grade, payments with printed receipts, discounts, who owes, reminders and the parent's view |
| 52 | Online admission applications ✅: families apply from the school's public page, the office books interviews, decides and admits in one step |
| 53 | Staff attendance ✅: daily staff register with approved leave filled in, optional self check-in, printable monthly summary |
| 54 | Lesson checks and timed exams ✅: questions at the end of lessons with instant feedback, timed online quizzes that save answers and submit themselves, answer review |
| 55 | Progress report ✅: each child's term performance by subject against the class, trends, attendance, homework, online learning and advice for parents; printable and in the app API |
| 56 | Weekly family summary ✅: every week each parent gets a short message on their child's attendance, new marks, homework, online learning and next week's tests, with a This week page |
| 57 | Question bank ✅: teachers keep quiz questions by subject, grade and topic, build new online quizzes from them by hand or at random, and see which questions students find hard |

Details and checklists: [docs/BUILD_PLAN.md](docs/BUILD_PLAN.md).

---

## Contributing

1. Create a branch: `feature/<phase>-<module>`
2. Follow the conventions in the Build Plan (tenant scoping, policies, actions, tests)
3. New school-owned models must use `BelongsToSchool`; the tenancy tests check this
4. Open a pull request; CI must pass

## License

No license has been chosen yet. Until one is added, all rights are reserved by the project owner.
