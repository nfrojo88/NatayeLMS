# Nataye LMS — Build Plan

**Version:** 1.0 · **Prepared:** 11 December 2026
**Source:** [`NATAYE_MASTER_BLUEPRINT.md`](./NATAYE_MASTER_BLUEPRINT.md) (Sections 5, 6, 10, 11.1, 12, 13)

This plan turns the blueprint into an ordered, buildable sequence for **Nataye LMS**, a multi-school LMS for primary and secondary schools that supports online and physical classroom learning.

> Items marked **[Confirmed]** come from the blueprint's established decisions. Items marked **[Proposed]** are engineering defaults chosen so work can start. Each one can be changed, and should be recorded in [`DECISIONS.md`](./DECISIONS.md) when approved or replaced.

---

## 1. Scope

### In scope for v1 (Phases 0–5)
School onboarding, users and roles, student and guardian records, academic structure, enrollment, timetables, attendance, course content, assignments, exams and grading, report cards, parent portal, announcements, notifications, and reports.

### Deferred (Phase 6+)
EduTube integration, AI tutor, multilingual UI beyond English, mobile apps, SMS/push, school fees, offline mode, exam proctoring. (Phase 6 has started: video library and mobile API are built.)

### Out of scope for this repository
Nataye Tech (licensing, jewelry, supermarket), Nataye Budget, and standalone EduTube. They are separate products with their own databases (Blueprint §1, §8.9).

---

## 2. Technology Stack

| Area | Choice | Status |
|------|--------|--------|
| Language / framework | PHP 8.3+, Laravel (latest stable) | **[Confirmed]** Laravel; version **[Proposed]** |
| Database | MySQL 8+, InnoDB, `utf8mb4` | **[Confirmed]** baseline |
| Primary keys | `BIGINT UNSIGNED` auto-increment | **[Proposed]** (Blueprint §6.1 says to pick one convention) |
| Frontend | Blade + Livewire + Tailwind CSS | **[Proposed]** (server-rendered, simple to host) |
| Auth | Laravel Fortify (session) + Sanctum (future API / mobile) | **[Proposed]** |
| Queue / cache | Redis (database driver fine for local dev) | **[Proposed]** |
| File storage | Laravel filesystem: local private disk in dev, S3-compatible in prod | **[Proposed]** |
| Mail | SMTP via Laravel Mail | **[Proposed]** |
| PDFs (report cards) | `barryvdh/laravel-dompdf` | **[Proposed]** |
| Testing | Pest (on PHPUnit) | **[Proposed]** |
| Code quality | Laravel Pint, Larastan (level 6+) | **[Proposed]** |
| CI | GitHub Actions: lint, static analysis, tests on MySQL 8 | **[Proposed]** |

---

## 3. Architecture Decisions

### 3.1 Multi-tenancy: one database with a `school_id` column **[Proposed]**
- Every school-owned table has an indexed `school_id` (Blueprint §5.5, §6.14).
- A `BelongsToSchool` trait on tenant models:
  - adds a global scope that filters by the current school;
  - sets `school_id` automatically on create;
  - throws if no school context is set (fail closed, never "show everything").
- The current school is resolved by middleware from the signed-in user's active `school_memberships` row and stored in a `CurrentSchool` singleton. Users with more than one membership pick a school after login.
- Platform Super Admin routes run under a separate route group that explicitly bypasses the scope and are audited.
- Cross-tenant references (e.g. enrolling a student into another school's section) are blocked by validation rules (`Rule::exists(...)->where('school_id', …)`) and service-level checks. A plain foreign key is not enough (Blueprint §6.14).

### 3.2 Authorization
- RBAC tables from Blueprint §6.2: `roles` (per school, or global when `school_id` is null), `permissions`, `role_permissions`, `membership_roles`.
- Permission codes are namespaced by module, e.g. `students.view`, `attendance.submit`, `grades.publish`.
- Every protected action goes through a Laravel **Policy**, which checks:
  1. the permission held through the current membership, and
  2. scope rules: a teacher only for assigned offerings, a student only for themselves, a parent only for verified linked children.
- A `Gate::before` grants all to Platform Super Admin, and only on platform routes.

### 3.3 Code organization **[Proposed]**
Domain modules under `app/Domains/` (Blueprint §6.15):

```
app/
├── Domains/
│   ├── Identity/            # users, auth, sessions
│   ├── Tenancy/             # schools, campuses, memberships, CurrentSchool
│   ├── Access/              # roles, permissions, policies helpers
│   ├── SchoolAdministration/
│   ├── People/              # students, guardians, staff
│   ├── Academics/           # years, terms, levels, grades, sections, subjects, offerings, enrollments
│   ├── Timetable/
│   ├── Attendance/
│   ├── LearningContent/     # courses, modules, lessons, resources, progress
│   ├── Assignments/
│   ├── Assessments/
│   ├── Grading/             # scales, results, report cards
│   ├── ParentPortal/
│   ├── Communication/       # announcements, messages, notifications
│   ├── Reporting/
│   ├── Media/
│   └── Audit/
│       (each: Models/, Actions/, Policies/, Http/, Events/, Jobs/)
├── Http/Middleware/         # ResolveCurrentSchool, EnsureActiveMembership
database/
├── migrations/              # ordered as in Section 5
├── factories/
└── seeders/                 # PermissionSeeder, SystemRoleSeeder, DemoSchoolSeeder (local only)
tests/
├── Feature/<Domain>/
└── Tenancy/                 # cross-tenant isolation suite
```

### 3.4 Conventions
- Multi-step workflows (enroll student, publish results, submit attendance) are **Action** classes wrapped in `DB::transaction`.
- Input is validated with **Form Requests**, and API output goes through **API Resources**.
- Side effects (notifications, PDF generation, imports) run as **events + queued jobs**.
- Timestamps are stored in UTC and shown in `schools.timezone`.
- Soft deletes / archival for schools, students, assessments, and grades. Hard deletes are restricted where dependants exist.
- Uploaded files go on a private disk and are served through signed, policy-checked routes. Validate MIME type and size, and keep a hook for malware scanning.
- `audit_logs` entries for sensitive changes: attendance corrections, grade changes, role changes, guardian links, and enrollment status.
- Demo data is never shown as real data. Empty states must be honest (Blueprint §1.2, §13).

---

## 4. Default Values for Open Decisions

Blueprint §12 lists LMS decisions that are not yet made. These defaults let the build start. All of them are **[Proposed]** and are designed to be configurable rather than hard-coded.

| Open question | Build default |
|---------------|---------------|
| Curriculum | None hard-coded. Schools define levels, grades, and subjects. |
| Grade range / naming | Configurable `education_levels` + `grades`; seed a template of Primary 1–8 and Secondary 9–12 that schools can edit. |
| Academic year / terms | Configurable; template of 2 semesters. |
| Grading scale | Configurable `grading_scales` + bands; seed a percentage → letter template. |
| Promotion rules | Manual promotion by Registrar in v1; automatic rules later. |
| School fees | Out of v1. *Changed:* record-keeping of fees added in Phase 51 (Decision #118); online payment still out. |
| Multiple campuses | Schema supports it; UI hidden unless enabled in school settings. |
| Offline mode / proctoring | Out of v1. |
| Notification channels | In-app + email in v1. |
| Login identifier | Email or phone, unique per platform. |
| Data retention / consent | Must be decided before a pilot with real students (blocks Phase 5 release, not development). |

---

## 5. Migration Order

Migrations must run in dependency order. Prefix each group as shown.

| # | Group | Tables |
|---|-------|--------|
| 01 | Identity & tenancy | `schools`, `campuses`, `users`, `school_memberships` |
| 02 | Access | `roles`, `permissions`, `role_permissions`, `membership_roles` |
| 03 | Audit & ops | `audit_logs`, `imports`, framework tables (`jobs`, `failed_jobs`, `cache`, `sessions`, `notifications`*) |
| 04 | People | `students`, `guardians`, `student_guardians`, `staff_profiles` |
| 05 | Academics | `academic_years`, `terms`, `education_levels`, `grades`, `sections`, `subjects`, `class_offerings`, `enrollments` |
| 06 | Timetable | `class_timetables` |
| 07 | Attendance | `attendance_sessions`, `attendance_records`, `attendance_change_logs` |
| 08 | Media & content | `learning_resources`, `courses`, `course_sections`, `course_enrollments`, `modules`, `lessons`, `lesson_resources`, `lesson_progress` |
| 09 | Assignments | `assignments`, `assignment_targets`, `assignment_submissions`, `submission_files`, `assignment_grades` |
| 10 | Assessments | `assessments`, `assessment_questions`, `assessment_attempts`, `assessment_answers` |
| 11 | Grading | `grading_scales`, `grading_scale_bands`, `student_subject_results`, `report_cards`, `report_card_items` |
| 12 | Communication | `announcements`, `announcement_targets`, `messages`, `message_participants` |
| 13 | (Phase 6) Video | `videos`, `video_learning_metadata`, `video_watch_progress`, `video_reports` (categories replaced by subject/grade metadata, Decision #52) |
| 14 | (Phase 6) AI tutor | `ai_tutor_sessions`, `ai_tutor_messages` |

\* Use Laravel's built-in `notifications` table, adding a nullable `school_id` column (Blueprint §6.9).

**Schema notes to carry into the migrations:**
- `lessons.video_id` stays nullable without a foreign key until group 13 exists. Add the FK in a group-13 migration.
- **One active enrollment per student per academic year:** MySQL has no partial unique index. Use a generated column `active_key = IF(status='active', 1, NULL)` with UNIQUE (`student_id`, `academic_year_id`, `active_key`), and also check in `EnrollStudent`.
- **`attendance_sessions` unique key:** (`class_offering_id`, `attendance_date`, `session_label`) treats a NULL label as distinct. Make `session_label` NOT NULL with default `''`.
- **`sections` unique key:** use (`school_id`, `academic_year_id`, `grade_id`, `name`). Blueprint §6.14 writes `section_name`; the column is `name`.
- **Naming clash:** the blueprint uses `modules` for course modules. Nataye Tech also has a `modules` table, but in a separate database, so there is no clash here. Name the model `CourseModule` to avoid confusion with Laravel modules.
- Restrict access to `assessment_questions.answer_key_json`: hide it on the model and never send it to student views.

---

## 6. Phased Build Plan

Each phase ends with a demoable increment and must meet the Definition of Done (Section 8).

### Phase 0 — Project Setup
**Goal:** an empty but production-shaped Laravel app with CI.

- [x] Create the Laravel project (Laravel 13, PHP 8.3, MySQL 8). Local Docker/Sail setup not added yet
- [x] Pint + PHPUnit; `composer lint`, `composer format`, `composer test` scripts. *Changed:* PHPUnit instead of Pest, Larastan deferred (see DECISIONS #10–11)
- [x] GitHub Actions workflow (`.github/workflows/ci.yml`): install, Pint check, asset build, tests on a MySQL 8 service
- [x] `.env.example` with all required keys; no secrets committed
- [x] Tailwind + Livewire installed; responsive base layout, permission-based nav, empty-state component
- [x] Domain folders created as modules are built (`app/Domains/{Tenancy,Access,Identity,Audit}` so far)
- [ ] Error tracking and logging configuration placeholders *(not done; needs a provider choice)*

**Exit:** CI is green on an empty app, and `README` setup steps work from a fresh clone.

### Phase 1 — Foundation: Tenancy, Auth, RBAC, Onboarding
**Migrations:** groups 01–03

- [x] `School`, `Campus`, `User`, `SchoolMembership` models
- [x] `BelongsToSchool` trait, `CurrentSchool` service, `ResolveCurrentSchool` middleware, school switcher for multi-membership users
- [x] Authentication (Fortify): login, logout, password reset, rate-limited login, suspended-account blocking. Email is verified by accepting the invitation link
- [x] RBAC: `AccessSeeder` syncs all module permission codes and the system roles (School Admin, Registrar, Academic Director, Teacher, Student, Parent); every permission code is a Gate. Super Admin is the `users.is_platform_admin` flag
- [x] Platform admin area: create school → `pending` → activate; suspend / archive with allowed transitions only
- [x] **School onboarding workflow** (Blueprint §5.4): create tenant → invite school admin → admin completes profile and settings (timezone, contact). Logo upload deferred to the Media module
- [x] School settings page (`settings_json`: campuses toggle, late-submission policy)
- [x] Staff invitation by email (signed 7-day link) with role assignment; role changes; suspend / restore access; last School Admin is protected
- [x] Audit logging service + `Auditable` trait (schools, memberships, campuses, roles, role changes)
- [x] **Tenancy test suite:** scope, fail-closed, cross-school write refusal, cross-school URL access (404), and a convention test that every tenant model has an indexed `school_id`

**Exit:** two schools can be onboarded with their own admins, and each admin sees only their own school.

### Phase 2 — School Operations
**Migrations:** groups 04–06

- [x] Academic structure CRUD: academic years (with one `is_current`), terms, education levels, grades, sections, subjects
- [x] Structure templates (Section 4) applied when a school is created
- [x] Students: profile, admission number (unique per school), status history *(photo upload waits for the Media module)*
- [x] Guardians: create/link, relationship, permission flags, **verification step** before portal access
- [x] Staff profiles: employee number, job title, employment status
- [x] **Admission & enrollment workflow** (Blueprint §5.4): duplicate checks, one active enrollment per year, guardian linking, student account invitation
- [x] Class offerings: subject × section × year (× term), with teacher assignment
- [x] Timetable builder per section, with clash detection for teacher and room
- [x] CSV import for students (with a primary guardian per row) and staff (`imports` table, queued, with a row-level error report)
- [x] Manual promotion / transfer / withdrawal actions with status history

**Exit:** a school can set up a year, import students, enroll them into sections, and assign teachers to offerings.

### Phase 3 — Classroom Operations
**Migrations:** groups 07–08, 12

- [x] Teacher dashboard: only their assigned offerings and today's timetable
- [x] Attendance: create a session per offering and date, mark present/absent/late/excused, draft → submitted → approved
- [x] Attendance corrections write `attendance_change_logs` with a required reason; never silently overwrite
- [x] Courses linked to subject/grade; course sections linked to class offerings; auto-enroll students from the section's enrollments
- [x] Modules and lessons (text, file, link, mixed), ordering, publish/unpublish, `published_at` *(lesson text is Markdown; video lessons wait for Phase 6)*
- [x] Learning resources upload (private disk, validated, signed download URLs)
- [x] Student learning view: enrolled courses, lessons, progress tracking (`lesson_progress`), resume where they left off
- [x] Announcements: school-wide and class-level, with audience targeting and expiry
- [x] In-app + email notifications (queued) for new announcements and published lessons

**Exit:** a teacher takes attendance and publishes a lesson, a student studies it, and progress is recorded.

### Phase 4 — Assessment
**Migrations:** groups 09–11

- [x] Assignments: create, target a class or selected students, availability and due dates, submission type, late policy from school settings
- [x] Student submission: text and/or files, timestamp recorded, attempts/versions preserved
- [x] Teacher grading: score, feedback, **release** step (`released_at`) before students or parents see results
- [x] Assessments: types (quiz/test/exam/project/practical), weight, scheduling, status lifecycle
- [x] Online quizzes: question types (multiple choice, true/false, short answer), auto-marking where possible, manual marking queue for the rest
- [x] Physical exam mark entry (bulk grid per offering)
- [x] Grading scales and bands per school; calculate `student_subject_results` from weighted assessments
- [x] Results workflow: draft → approved (Academic Director) → published; corrections after publish need permission, a reason, and an audit entry
- [x] Report cards: generated from published results (queued PDF), per term

**Exit:** a full term's assessments produce a published report card for a student.

### Phase 5 — Parent Portal & Reporting
**Migrations:** group 14 (notification preferences on `school_memberships`)

- [x] Parent dashboard: list of verified linked children only, with a child switcher
- [x] Per child: attendance, released assignment results, published grades, report cards, announcements, all according to `student_guardians` permission flags
- [x] Parent notification preferences
- [x] Messaging (teacher ↔ parent) if enabled in school settings — built in Phase 8 with the rules in Decision #68; students do not take part
- [x] Reports: enrollment, attendance summaries, assignment completion, grade distribution, class/subject performance, student progress, audit report
- [x] Every report reuses the same tenant scope and policies as normal screens; add tests for that
- [x] CSV / PDF export of reports
- [x] **Pilot readiness:** data retention and consent policy, backup and restore runbook, production deployment checklist — see [PILOT_READINESS.md](PILOT_READINESS.md); the policy is a draft awaiting the school's sign-off

**Exit:** ready for a pilot with one real school.

### Phase 6 — Extended Learning (after pilot)
- [x] EduTube video integration: school video library (YouTube links or uploaded MP4/WebM), subject/grade/topic metadata, draft → published, viewer reports and moderation (block/restore), watch progress, video lessons
- [x] Multilingual UI: **Amharic** (`lang/am.json`, `lang/am/*.php`), language switcher, per-user and per-school default, API `Accept-Language`. Student and parent pages, menus and sign-in are translated; teacher pages added in Phase 7, admin pages in Phase 8 (Decisions #59, #67, #69)
- [x] REST API via Sanctum for mobile apps (`/api/v1`): device tokens, school chosen by header, student learning, results, notifications, announcements, parent child views, videos
- [ ] SMS / push notifications. **Postponed** by the product owner (2026-12-12)
- [ ] AI tutor (group 14), **only after** the child-safety, consent, and retention review (Blueprint §6.11). **Postponed** by the product owner (2026-12-12)

---

## 7. Testing Strategy

| Layer | What to test |
|-------|--------------|
| Tenancy | Automated suite that loops over every `BelongsToSchool` model and checks cross-school access is refused for list, show, update, delete, and report |
| Authorization | Policy tests per role: teacher outside assignment, student viewing another student, parent viewing an unlinked child, unverified guardian |
| Business rules | One active enrollment per year, attendance correction log, grade release gating, late-submission policy, published-grade correction audit |
| Workflows | Feature tests for onboarding, enrollment, assignment lifecycle, results → report card |
| Files | Upload type/size rejection, private access, signed URL expiry |
| Calculations | Weighted results and grading-band boundaries (e.g. 89.99 vs 90.00) |

Target: every Action class and Policy has tests. CI blocks merges on failures.

---

## 8. Definition of Done (per module)

From Blueprint §13. A module is done when:

1. Migrations are complete and reproducible (`migrate:fresh --seed` works)
2. Relationships, indexes, and constraints are implemented
3. Authentication and authorization are enforced through policies
4. Tenant and user ownership is verified on every endpoint
5. Create / read / update / archive flows work end to end
6. Validation and error handling are in place
7. Empty, loading, success, and failure states are designed
8. Reports use real database data
9. Sensitive operations are audit-logged
10. Automated tests cover the key business rules
11. Layouts work on mobile, tablet, and desktop
12. No demo data is presented as real
13. Backup and restore are documented (for production data)
14. User-facing help text or docs exist

---

## 9. Working Process

- **Branches:** `feature/<phase>-<module>` → pull request → CI green → review → merge to `main`.
- **Decisions:** record every approved or replaced **[Proposed]** item in [`DECISIONS.md`](./DECISIONS.md) with date, owner, rationale, and affected modules.
- **Schema changes:** update the blueprint's database section and this plan in the same PR as the migration.
- **Releases:** tag at the end of each phase (`v0.1.0` = Phase 1, …, `v1.0.0` = Phase 5 pilot-ready).

### Phase 7 — Pilot completion
Items deferred from earlier phases that needed no outside decision.

- [x] Cross-school isolation sweep: a test signs in as another school's admin and calls **every** route with the demo school's records (web and API); each must answer 403 or 404
- [x] All times shown in the **school's time zone** (attendance, imports, student profile, announcements)
- [x] **Student photos** and **school logo**: re-encoded on upload (removes location data), private disk, shown to staff with `students.view`, the student, their verified guardians and the student's teachers. The logo appears in the header, settings and report cards
- [x] **Campuses**: create, edit, deactivate, delete when empty; place students and staff on a campus; filter students by campus
- [x] **Docker Compose** for local development: app, queue worker, scheduler, MySQL 8.4
- [x] **Amharic for teacher pages**: classes, attendance, courses, lessons, assignments, assessments, gradebook, announcements, video form and moderation. Admin setup pages (academics, staff, imports, settings, report cards, grading, reports, platform) and staff status messages are still English

### Phase 8 — Messaging and full Amharic
- [x] **Teacher–parent messages** (`conversations`, `conversation_participants`, `messages`, `message_reports`): off until the school turns it on; staff ↔ verified guardians only, one conversation per staff member, guardian and student; unread count in the header; notifications and email say a message arrived but not what it says
- [x] **Reporting and review**: either side can report a message; reviewers (`messages.review`, School Admin) are notified, can open that conversation, hide the message with a reason, or dismiss the report
- [x] **Amharic everywhere a school member works**: admin and setup pages, status messages after saving, validation messages from the system, and status labels (Draft, Published, Active…). Still English: PDF report cards and reports, CSV exports, emails, and history notes saved earlier

### Phase 9 — Security and data care
- [x] **My account** (`/account`, every signed-in user): change name and phone (not the email: the school corrects it, see Phase 10), change password, signed-in devices with "sign out other devices", mobile app tokens with revoke
- [x] **Two-step sign-in** (authenticator app codes, Fortify): optional per person, with 8 one-time recovery codes; changes need the password confirmed in the last 3 hours. A school can **require it for staff** (settings); staff without it are sent to My account before any school page
- [x] **Security headers** on every page: Content-Security-Policy, no framing, no MIME sniffing, referrer and permissions policy, HSTS over HTTPS
- [x] **Retention command** `php artisan nataye:retention` (report) / `--apply` (delete): notifications, audit log, attendance, submission files and written answers, quiz answers, with periods from the draft policy in `config/retention.php`. Not scheduled until the policy is signed off
- [x] **Student data download** (JSON) for a family's request to see their data: `students.manage`, recorded in the audit log

### Phase 10 — School calendar and account help
- [x] **School calendar** (`school_events`): holidays, school closures, exam periods, events and meetings, one day or several (up to 120 days); for everyone or staff only. Everyone sees the month view and a "Coming up" list on the dashboard; changes need `calendar.manage` (School Admin, Academic Director). Mobile API `GET /api/v1/calendar?month=YYYY-MM`
- [x] **No attendance on holidays and closures**: the register page says there are no classes, saving is refused, and the teacher's dashboard says so (a register started before the day was marked can still be finished)
- [x] **Account help** on the staff page and the student page: correct the sign-in email (both addresses are told; a pending invitation is sent again to the corrected address), send an invitation again, turn off two-step sign-in for someone who lost their phone. Only for people who belong to this school alone; audited
- [x] **Invitation links are tied to the address** they were sent to: after a correction, the old link stops working

### Phase 11 — Timetables for everyone and stricter browser security
- [x] **My timetable** for students (their section) and teachers (their own periods, with sections), and a **timetable per child** for verified guardians (on every verified link, academic access not needed). This week's dates, today highlighted, holidays and closures marked; at the weekend the coming week is shown. Day names follow the chosen language (also on the admin timetable page)
- [x] Mobile API: `GET /api/v1/student/timetable` and `GET /api/v1/children/{student}/timetable`
- [x] **Account help for guardians**: a "Sign-in help" link next to each guardian with an account on the student page (`guardians.manage`)
- [x] **No inline JavaScript**: confirm dialogs, the phone menu, filters that submit on change, "mark everyone present" and the video source switch moved to `resources/js/app.js` with data attributes; the Content-Security-Policy now refuses inline scripts. A test fails if a view adds an inline script or `on…=` handler

### Phase 12 — Daily overview
- [x] **Students**: "Today" (today's periods, or the holiday) and "Due soon" on the dashboard: assignments not handed in that are due in the next 7 days or overdue by up to 14 days (only where late work is still accepted), and open online quizzes not yet taken
- [x] **Guardians**: the same "Today" on each child's page; "Due soon" only with academic access
- [x] **Teachers**: a "To do" panel: hand-ins waiting for a grade (latest attempt per student), quiz attempts waiting for marking, and registers missing or left as drafts for timetabled classes in the last 7 days (holidays and closures skipped), each linking to the page that resolves it
- [x] Mobile API: `GET /api/v1/student/agenda` and `GET /api/v1/children/{student}/agenda` (work left out without academic access)

### Phase 13 — Guardian management at scale
- [x] **Guardians page** (`guardians.manage`): every guardian of the school with their children, search by guardian, phone, email or student, and filters by portal status; counts at the top (guardians, links waiting, using the portal, invited, no email)
- [x] **Verify many links at once**: tick the waiting links (or "select all on this page") and verify them together; guardians with an email are invited to the parent portal
- [x] **Guardian page**: correct name, phone, address and (until they have a portal account) email; adding an email to a verified guardian invites them. Per child: relationship, primary contact (only one per child), may pick up, academic access, notifications. Sign-in help when they have an account
- [x] Guardian names on the student page link to the guardian page

### Phase 14 — Absence notes
- [x] **Guardians report absences** from the child's page ("Report an absence"): first and last day, reason (illness, medical appointment, family matter, religious observance, travel, other) and optional details. Any verified link may; waiting notes can be withdrawn. Mobile API `GET/POST /api/v1/children/{student}/absences`
- [x] **The school answers** on the Absence notes page (`attendance.approve`, linked from Attendance and the dashboard): accept, or decline with a reply to the family. The family is notified either way
- [x] **Accepting excuses absences**: "absent" marks on those days become "excused" (through the correction log for submitted registers); registers taken later on those days turn "absent" into "excused" automatically, and no absence notification is sent
- [x] Teachers see "Absence reported" or "Absence note" next to the student on the register; accepted notes are pre-filled as excused and kept by "Mark everyone present"
- [x] **Notes by phone or on paper**: the school records them itself, accepted at once

### Phase 15 — Live lessons
- [x] **Teachers schedule live lessons** on the class page (`teach` on the class: the class teacher with `courses.manage`, or `courses.manage_all`): title, start (school time), 10–240 minutes, online with an `https://` meeting link or in a room, and a note for students. Up to 90 days ahead; no two at the same time for one class. Cancelling with an optional reason
- [x] **The class is told** when a lesson is scheduled or cancelled (in-app notification, "New lessons" preference)
- [x] **Students** see "Live lessons" on the dashboard for the next 7 days; the **Join** button and link appear from 15 minutes before the start until the end. **Guardians** see the schedule on the child's page, never the link. Teachers see their coming lessons on the dashboard
- [x] Mobile API: `live_lessons` in `GET /api/v1/student/agenda` and `GET /api/v1/children/{student}/agenda` (`join_url` only for the student, only when it is time)


### Phase 16 — Brand interface refresh (MVP polish)
- [x] **Brand look everywhere** (Decision #83): Sora and Noto Sans Ethiopic bundled with the app, brand palette and gradient, 20px cards with soft shadows, the circuit-board "N" logo and an SVG favicon
- [x] **New app shell**: a sidebar grouped by task with icons and the current page highlighted, the school's logo or initial, a top bar with message and notification counts, the user's initials, and sign out; on phones the sidebar slides over the page (backdrop, close button and Escape close it)
- [x] **Light and dark themes**, switched in the sidebar and remembered per browser; language switch restyled as a segmented control
- [x] **Sign-in pages** in two columns: a navy brand panel with the circuit pattern beside the form
- [x] **Dashboard** opens with a greeting banner (good morning/afternoon/evening, today's date in the school's time zone); school setup shows progress ("6 of 7 done")
- [x] **One set of components**: buttons (primary, secondary, danger, success, small), inputs with a clear focus ring and error state, panels, tables, badges, empty states with an icon, status and error messages; raw buttons and inputs in every page moved onto them
- [x] **Branded error pages** for 403, 404, 419, 429, 500 and 503
- [x] Accessibility: skip-to-content link, visible keyboard focus, current page marked with `aria-current`, labelled icon buttons, reduced motion respected

### Phase 17 — Quick search
- [x] **One search box** in the top bar (a search button on phones); press `/` on any page to jump to it (Decision #84)
- [x] Finds **students** by name, full name or admission number, **guardians** by name, phone or email, **staff** by name or email, and this year's **classes** and **sections** ("Grade 3 B", "Mathematics")
- [x] **Only what the user may already see**: each group follows the permission of its list; teachers find only their own classes; students and guardians do not get search
- [x] Results grouped with a count, up to 8 per group, "see all" to the full student or guardian list; clear messages for too-short and no-result searches
- [x] Safe input: inside the current school only, `%` and `_` matched literally, at most 100 characters, 60 searches a minute

### Phase 18 — Install on phones
- [x] **Web app manifest** with the Nataye name, navy theme and icons (192 and 512 px, normal and "maskable" for Android, plus an Apple touch icon), opening full screen at the dashboard (Decision #85)
- [x] **Service worker** that keeps only the offline page and built files; school pages and API answers are never stored on the device
- [x] **Offline page** in English and Amharic when a page cannot load
- [x] **"Install the app on this device"** button in the menu, shown only when the browser offers installing; install steps for Android and iPhone on My account
- [x] Checked in Chrome: the app is installable with no manifest errors, and only the offline page and built files are cached

### Phase 19 — Announcement read receipts
- [x] **A read is recorded** the first time a member of the audience opens a published announcement, on the website or in the app (new `announcement_reads` table and `POST /api/v1/announcements/{id}/read`; the app's list also says which are read) (Decision #86)
- [x] **"Who has read it"** on the announcement page for its manager: read count and share, parents / students / staff, and the people who have not read it yet, with parents' children (and phone for guardian managers) to follow up
- [x] **"Read by"** column on the manage list; **"New"** marker for readers on announcements they have not opened; readers are told the school can see they opened it
- [x] Read records removed after 12 months by `nataye:retention` (policy table updated)

### Phase 20 — Printable paper sheets
- [x] **Monthly attendance register** per class: the class's school days only (timetabled weekdays, inside the academic year, no holidays or closures), month by month, A4 landscape, with the P / A / L / E key and a signature line (Decision #87)
- [x] **Class list** per section with admission numbers, subjects and teachers; guardian names and phones only for staff who manage guardians
- [x] **Mark sheet** per exam or test, with the maximum score
- [x] Printed or saved as PDF from the browser, in English or Amharic; links from the class, section and exam pages; access follows the page each sheet comes from

### Phase 21 — Data checks
- [x] **Data checks** page: ten checks for gaps that stop people using Nataye (no current year or terms, classes without a teacher, students without a section or verified guardian, full sections, links waiting, guardians without email, sections without a timetable, staff never signed in), each with examples and a "Fix" link (Decision #88)
- [x] Each check shown only to people who may fix it; dashboard alert for school admins when checks need attention
- [x] Screenshots of the system in `docs/screenshots/`

### Phase 22 — Students to follow up
- [x] **Follow-up list**: students often absent, with low attendance, often late or with missing work over the last 30 days, with filters by reason and a "Message parents" link (Decision #89)
- [x] Whole school for attendance and results overseers; teachers see their own classes only, counted from their own classes; limits in `config/followup.php`
- [x] Dashboard alert for staff who see the list; demo data includes a student who is often absent

### Phase 23 — Parent–teacher meetings
- [x] **Meeting times** (`meeting_slots`): teachers offer back-to-back times on a day with a place, see who booked and why, remove free times or cancel booked ones with a reason (Decision #90)
- [x] **Booking** by guardians on a verified link, with the teachers of the child's classes this year; one meeting per teacher and child; cancel up to an hour before; works on phones and in Amharic
- [x] Teachers and families are notified (new "Parent–teacher meetings" notification kind); booked meetings on the dashboard for both
- [x] Removed 12 months after the meeting by `nataye:retention`; demo data has meeting times with one booking

### Phase 24 — Learning progress
- [x] **Class progress** for teachers: students against published lessons (finished, opened, not opened), percentage, last opened, finishes per lesson; linked from the class page (Decision #91)
- [x] **Online lessons** on the parent's child page for guardians with academic access: lessons finished per course and the next lesson
- [x] Demo data has students at different points of the Mathematics course

### Phase 25 — Class diary
- [x] **Class diary** (`class_diary_entries`): one entry per class and day with what was covered, notes and homework; written up to 30 days back by whoever teaches the class; latest entries on the class page (Decision #92)
- [x] **Students** read the last 14 days of their classes (new "Class diary" menu item); **guardians with academic access** from the child's page
- [x] App API: `GET /api/v1/student/diary` and `GET /api/v1/children/{student}/diary`
- [x] Demo data has three Mathematics diary entries

### Phase 26 — Homeroom teachers
- [x] **Homeroom teacher per section** (`sections.homeroom_membership_id`), chosen on the section page by `academics.manage` from Teacher-role staff (Decision #93)
- [x] **My homeroom** page: today's marks and the last 30 days in every subject, missing work and verified parents per student
- [x] Follow-up list, messages and meeting booking include the homeroom teacher's whole section; parents see the homeroom teacher first and on the child's page
- [x] Data check "Sections without a homeroom teacher"; demo section A has one

### Phase 27 — Report card comments
- [x] **Conduct grade (A–D) and class teacher's comment** per student and term (`report_card_comments`), written by the homeroom teacher or report-card staff on one page per section (Decision #94)
- [x] Printed on the report card PDF with the class teacher's name; locked once the card is published; changes after a card was made are flagged until it is generated again
- [x] Report cards page shows each student's conduct; data check "Report cards without a class teacher's comment"; included in the student data export
- [x] Demo data has comments for two students of section A

### Phase 28 — Rank in class
- [x] School setting "Show each student's rank in class on report cards", off by default (Decision #95)
- [x] Rank by the card's average within the section, ties share a rank; printed as "Rank in class: N of M" and shown on the Report cards page
- [x] Demo school has it switched on

### Phase 29 — Year-end results
- [x] **Year-end results page** per section: term averages, yearly average and a suggested outcome from the school's pass mark (new setting, default 50%) (Decision #96)
- [x] **Decisions** (`year_end_decisions`): Promoted or Repeats the grade, with a note; accept all suggestions in one step
- [x] Last term's report card shows the year; Promote students leaves repeaters unticked; included in the student data export

### Phase 30 — Student transcript
- [x] **Transcript** print page from the student's record: every year's subjects per term, averages, conduct and year-end decision, published results only (Decision #97)
- [x] Registrars and report-card staff only; each opening recorded in the audit log; signature lines and stamp space

### Phase 31 — Test and exam schedule
- [x] **Coming tests and exams** (next 21 days) for students on the dashboard and for guardians with academic access on the child's page; also in the app agenda API (Decision #98)
- [x] **Section test schedule** print page with chosen dates; days with more than one test highlighted; linked from the section and homeroom pages
- [x] **Same-day warning** on a test's page when the section has another test that day
- [x] Demo data has three tests next week, two on the same day

### Phase 32 — Test notifications
- [x] Students and guardians with academic access are told when a test is scheduled, moved or postponed (Decision #99)
- [x] **Evening-before reminder** from 16:00 school time (`nataye:test-reminders`, hourly in the scheduler), sent once per date
- [x] New email setting "Tests and exams: new dates and reminders"

### Phase 33 — Student ID cards
- [x] Print ID cards for a section (from the section page) or one student (from the student page), bank-card size (Decision #100)
- [x] Photo, name, admission number, class, year, valid-until date (end of the academic year), school phone and a QR code with only the school code and admission number
- [x] Optional parent phone, only for staff who manage guardians

### Phase 34 — Behaviour notes
- [x] Teachers of a student's section and the homeroom teacher record praise or a concern, staff only or shared with the family (Decision #101)
- [x] Class page "Behaviour notes" with the class's students and this term's counts; a page per student; links from the homeroom page and the student record
- [x] Shared notes notify the student and verified guardians; they read them on "Notes from teachers"
- [x] Term counts beside each student on the report card comments page; new permission `behaviour.manage` (Academic Director)

### Phase 35 — Teacher absences and cover lessons
- [x] Record a teacher's absence; list the periods missed, skipping holidays (Decision #102)
- [x] Offer only free teachers for each period, fewest covers first; cover teachers are notified and see the lesson on My timetable
- [x] Students, families and the app API show "Teacher away" and the cover teacher
- [x] Printable cover sheet for a day; demo login `teacher2@nataye.test` covers two periods

### Phase 36 — Health and emergency information
- [x] Allergies, conditions, medicines, emergency plan and blood group per student (Decision #103)
- [x] Parents keep it up to date from the child's page; registrars can change it
- [x] Teachers of the section and the homeroom teacher can read it; every staff read is in the audit log
- [x] Red "Health" mark on attendance registers for students with an allergy or condition

### Phase 37 — Permission slips
- [x] Admins, academic directors and homeroom teachers send a permission slip to sections (Decision #104)
- [x] Parents are notified and answer yes or no from the child's page until the reply date
- [x] Staff follow answers with health marks, remind families once a day, close the slip and print a trip list

### Phase 38 — Pickup and early leave
- [x] Parents keep a list of up to six people besides themselves who may collect their child (Decision #105)
- [x] The registrar or homeroom teacher records an early departure; someone not on the list needs a phone check with a parent
- [x] The family is told at once; staff print a gate list for each section

### Phase 39 — School library
- [x] The registrar keeps a catalogue of books and copies, and lends them by admission number (Decision #106)
- [x] Limits: active students only, three books at once, a return date up to 90 days ahead
- [x] Overdue list with daily-limited reminders to the student and family; students search the catalogue, families see borrowed books

### Phase 40 — Clubs and activities
- [x] The academic director sets up clubs with a teacher as leader, places and whether students may join on their own (Decision #107)
- [x] Students join and leave (active students, up to three clubs); leaders add and remove members and print a member list
- [x] Leaders post notices to members and their families; families see their child's clubs

### Phase 41 — School transport
- [x] The registrar keeps bus routes with vehicle, seats, driver and assistant, and stops with pick-up and drop-off times (Decision #108)
- [x] Students are added to one route and stop by admission number; a printable route list for the bus
- [x] Messages to everyone on a route (such as a late bus); families see their child's bus, times and who to call

### Phase 42 — Staff leave requests
- [x] Staff ask for leave with dates, a reason and a note, and may withdraw while it waits (Decision #109)
- [x] The academic director or admin approves or declines, seeing the lessons that would need cover; nobody answers their own request
- [x] An approved teacher's leave becomes an absence in cover lessons; the requester is notified

### Phase 43 — Visitor log at reception
- [x] Reception signs visitors in with reason, host, badge and ID check, and out again (Decision #110)
- [x] The member of staff being visited is notified; the page shows who is on site now
- [x] The log for any day, signing everyone out at the end of the day, and a printable daily log

### Phase 44 — Room bookings
- [x] The academic director adds shared rooms (lab, hall, computer room) and can close them for booking (Decision #111)
- [x] Any member of staff books a room for part of a day; clashes with other bookings and with timetabled lessons in that room are refused
- [x] A week view per room, cancelling your own bookings, and managers cancelling with a reason that is sent to the member of staff

### Phase 45 — Nataye Academy and subscriptions
- [x] Nataye admin publishes courses with video lessons (upload or YouTube) for the Grade 6, 8 and 12 exams; free courses and free sample lessons (Decision #112)
- [x] Plans with prices; school subscriptions cover the whole school, student subscriptions one student (and their parents)
- [x] Payment requests activated by Nataye, printable one-time access codes, lesson progress

### Phase 46 — National exam practice
- [x] Question sets by topic, timed mock exams and past papers for the Grade 6, 8 and 12 exams (Decision #113)
- [x] Nataye pastes many questions at once or adds them one by one, with explanations; free-to-try sets
- [x] Instant feedback in topic practice; countdown, automatic hand-in, score and full review for timed exams; best scores

### Phase 47 — Academy progress, mistakes and renewals
- [x] Academy progress per student: lessons finished, scores by subject, sets to work on, recent practice; parents see their child's (Decision #114)
- [x] "My mistakes": wrong answers come back until answered right
- [x] Nataye's academy overview (subscriptions, value, learners, usage, hardest questions) and a reminder a week before a subscription ends

### Phase 48 — Academy in the mobile API
- [x] `/api/v1/academy`: status, plans, codes and payment requests; courses, lessons, video stream and progress (Decision #115)
- [x] Exam practice over the API without leaking answers early; progress (parents: a child's) and mistakes with retries
- [x] Locked content answers 402 `subscription_required`; shared rules between web and API

### Phase 49 — Exam countdown and study plan
- [x] Nataye sets the national exam dates; students choose their exam and a weekly goal (Decision #116)
- [x] Days left, this week's progress, a study streak, the next lesson and a practice set to try, on the academy page and the dashboard
- [x] The same plan in the mobile API

### Phase 50 — Course certificates
- [x] A certificate when every lesson of an academy course is finished, kept as it was on the day (Decision #117)
- [x] Printable on one A4 page by the student and their parents; listed in the app API
- [x] A public page to check a certificate by its code, showing only first name and initial

### Phase 51 — School fees
- [x] New **Accountant** role with `fees.manage`; fees per year for one grade or all grades, a bill for each enrolled student, families told (Decision #118)
- [x] Payments by cash, bank, Telebirr or cheque with numbered printable receipts; payments pay the earliest-due bills first
- [x] Discounts with a reason; cancelled receipts kept with a reason, never deleted
- [x] Who owes (printable, by grade, overdue only), weekly-limited reminders, each day's takings by method
- [x] Parents' fees page with receipts and how to pay; `GET /api/v1/children/{id}/fees`

### Phase 52 — Online admission applications
- [x] Public page per school (`/apply/{slug}`), switched on by the school, with its own message; reference to check the application with the phone number (Decision #119)
- [x] Applications list for the office by step and grade; notice for each new one; office notes
- [x] Interviews, offer / waiting list / decline with a message; emails to families who gave one
- [x] Admit in one step: student record, section and an unverified parent link from the application

### Phase 53 — Staff attendance
- [x] Daily register (present, late with arrival time, absent, note), mark the rest present; approved leave filled in; no future days or holidays (Decision #120)
- [x] Optional self check-in and check-out with a start time for lateness; "My attendance" for every staff member
- [x] Monthly summary per staff member, printable

### Phase 54 — Lesson checks and timed online exams
- [x] "Check your understanding" questions at the end of a lesson: instant right/wrong with explanations, retries, best score kept; passing (70%) completes the lesson (Decision #121)
- [x] Teachers see how many tried and passed and how the class did on each question
- [x] Online quizzes: time limit per student, answers saved as they go, automatic submission when time is up (also by a scheduled command), question chips and countdown
- [x] Questions and choices shuffled per student (optional); explanations and correct answers shown after marks are released (optional); per-question results for the teacher

### Phase 55 — Progress report and performance tracking
- [x] Term progress report built from released marks only: weighted subject averages, class average, change since the previous term, marks over time, status against the pass mark (Decision #122)
- [x] Attendance by month, homework handed in / late / missing, online lessons and check scores, teacher notes, coming tests
- [x] Strengths, areas to work on and plain "what to do next" advice for the family
- [x] For guardians with academic access (web, print, app API), the student ("My progress"), and staff: office, academic leaders, class teacher and the student's teachers

### Phase 56 — Weekly family summary
- [x] One weekly message per child for each guardian: attendance, new marks, homework, online learning, next week's tests and teacher notes (Decision #123)
- [x] Sent on the school's chosen day from 16:00, once per child and week; school setting and guardian preference to turn it off
- [x] "This week" page for families with earlier weeks, and the same data in the app API
- [x] Assessments record when they were published

### Phase 57 — School question bank
- [x] Bank of quiz questions by subject, grade, topic and difficulty, with search and filters (Decision #124)
- [x] Write questions into the bank or keep the questions of an online quiz; authors and results approvers can edit or remove
- [x] Add bank questions to a draft quiz by hand or at random by topic and difficulty; quiz copies stay unchanged when the bank changes
- [x] Results per bank question across every quiz that used it, with hard questions flagged

---

## 10. Progress Tracker

| Phase | Name | Status |
|-------|------|--------|
| 0 | Project Setup | Done (Docker added in Phase 7; error tracking still open) |
| 1 | Foundation | Done — 62 tests passing |
| 2 | School Operations | Done — 99 tests passing (student photos and campuses added in Phase 7) |
| 3 | Classroom Operations | Done — 126 tests passing (direct messages deferred) |
| 4 | Assessment | Done — 143 tests passing (parent result notifications move to Phase 5) |
| 5 | Parent Portal & Reporting | Done — 156 tests passing (messaging added in Phase 8; retention command added in Phase 9, policy awaiting sign-off) |
| 6 | Extended Learning | Done for now — video library, mobile API and Amharic, 184 tests passing; SMS/push and AI tutor postponed |
| 7 | Pilot completion | Done — isolation sweep, school time zone, photos and logo, campuses, Docker, Amharic teacher pages; 193 tests passing |
| 8 | Messaging and full Amharic | Done — teacher–parent messages with reporting, Amharic admin pages and messages; 199 tests passing |
| 9 | Security and data care | Done — My account, two-step sign-in (school can require it for staff), security headers, retention command, student data download; 209 tests passing |
| 10 | School calendar and account help | Done — calendar with holidays that stop attendance, dashboard "Coming up", calendar API; correcting emails, resending invitations, resetting two-step sign-in; 218 tests passing |
| 11 | Timetables for everyone, stricter browser security | Done — weekly timetables for students, teachers and guardians (web and API), guardian account help, no inline JavaScript; 226 tests passing |
| 12 | Daily overview | Done — today's classes and work due for students and guardians, a to-do list for teachers (grading, marking, missing registers), agenda API; 229 tests passing |
| 13 | Guardian management at scale | Done — guardians list with search and portal status, verify many links at once, edit guardian details and link permissions; 235 tests passing |
| 14 | Absence notes | Done — guardians report absences (web and API), the school accepts or declines, accepted notes excuse absences and pre-fill registers; notes taken by phone; 242 tests passing |
| 15 | Live lessons | Done — online or in-room lessons scheduled per class, class notified, join link shown to students only when it is time, schedule for guardians, agenda API; 247 tests passing |
| 16 | Brand interface refresh | Done — Nataye brand fonts, colours and logo, sidebar navigation, dark theme, new sign-in and dashboard, shared components, branded error pages; 251 tests passing |
| 17 | Quick search | Done — one search box for students, guardians, staff, classes and sections, limited to what each user may see, `/` shortcut; 257 tests passing |
| 18 | Install on phones | Done — installable web app (manifest, icons, service worker that stores no school pages), offline page in English and Amharic, install steps on My account; 262 tests passing |
| 19 | Announcement read receipts | Done — who has read each announcement by group, who to follow up with, "New" markers, read state in the app API, 12-month retention; 268 tests passing |
| 20 | Printable paper sheets | Done — monthly attendance registers with only real class days, class lists, mark sheets; A4, English or Amharic, print or save as PDF; 274 tests passing |
| 21 | Data checks | Done — ten checks of the school's records with examples and fix links, shown to the people who can fix them, dashboard alert; 278 tests passing |
| 22 | Students to follow up | Done — often absent, low attendance, often late or missing work over 30 days; whole school or own classes; dashboard alert; 283 tests passing |
| 23 | Parent–teacher meetings | Done — teachers offer times, parents book one per teacher and child, either side cancels, notifications, dashboard, 12-month retention; 287 tests passing |
| 24 | Learning progress | Done — per-class lesson progress grid for teachers, course progress for parents with academic access; 290 tests passing |
| 25 | Class diary | Done — what each class covered and the homework, for teachers, students and parents (web and app API); 293 tests passing |
| 26 | Homeroom teachers | Done — one class teacher per section who follows every subject and is the families' first contact; 296 tests passing |
| 27 | Report card comments | Done — conduct grade and the class teacher's comment on each term report card; 298 tests passing |
| 28 | Rank in class | Done — optional "N of M" rank on report cards, ties share a rank; 300 tests passing |
| 29 | Year-end results | Done — yearly average, pass mark and promotion decisions, on the last report card and the promotion screen; 302 tests passing |
| 30 | Student transcript | Done — printable record of every year's published results, conduct and decisions; 304 tests passing |
| 31 | Test and exam schedule | Done — coming tests for students and parents, printable section schedule, same-day warning; 306 tests passing |
| 32 | Test notifications | Done — notices when tests are scheduled, moved or postponed, and a reminder the evening before; 308 tests passing |
| 33 | Student ID cards | Done — printable cards for a section or one student with a QR code; 309 tests passing |
| 34 | Behaviour notes | Done — praise and concerns from teachers, shared with families when chosen; 313 tests passing |
| 35 | Cover lessons | Done — teacher absences, cover teachers chosen from those free, cover sheet; 316 tests passing |
| 36 | Health information | Done — allergies and emergency plans from parents, marks on registers, reads audited; 318 tests passing |
| 37 | Permission slips | Done — online consent for trips and events, reminders and a printable list; 320 tests passing |
| 38 | Pickup and early leave | Done — who may collect each student, early departures told to families, a gate list; 322 tests passing |
| 39 | School library | Done — catalogue, lending by admission number, overdue reminders, student and family views; 326 tests passing |
| 40 | Clubs and activities | Done — clubs with teacher leaders, joining and leaving, notices to members and families; 329 tests passing |
| 41 | School transport | Done — bus routes and stops, one route per student, route messages, family view and printable route list; 332 tests passing |
| 42 | Staff leave requests | Done — staff ask for leave online, approvers answer, approved teacher leave goes to cover lessons; 335 tests passing |
| 43 | Visitor log | Done — sign visitors in and out, host notified, who is on site now, printable daily log; 337 tests passing |
| 44 | Room bookings | Done — shared rooms, staff bookings checked against other bookings and the timetable, weekly room view, cancellations; 340 tests passing |
| 45 | Nataye Academy | Done — Nataye courses and videos for national exams, plans, school and student subscriptions, payment requests and access codes; 344 tests passing |
| 46 | National exam practice | Done — topic practice with instant feedback, timed mock exams and past papers, bulk question paste, scores and review; 347 tests passing |
| 47 | Academy progress, mistakes and renewals | Done — progress page for students and parents, mistakes review, Nataye overview, renewal reminders; 351 tests passing |
| 48 | Academy in the mobile API | Done — academy, practice, progress and mistakes endpoints for the phone app; 355 tests passing |
| 49 | Exam countdown and study plan | Done — exam dates, weekly goal, streak and next steps on web, dashboard and API; 360 tests passing |
| 50 | Course certificates | Done — certificate on finishing a course, printable, public check by code, API list; 364 tests passing |
| 51 | School fees | Done — Accountant role, fees per grade, payments with receipts, discounts, who owes, reminders, parents' view and API; 368 tests passing |
| 52 | Online admission applications | Done — public application page, reference check, interviews, decisions with emails, admit in one step; 372 tests passing |
| 53 | Staff attendance | Done — daily register with leave filled in, optional self check-in, monthly summary; 375 tests passing |
| 54 | Lesson checks and timed online exams | Done — end-of-lesson checks with explanations, timed quizzes with autosave and auto-submit, shuffling, answer review, per-question results; 381 tests passing |
| 55 | Progress report and performance tracking | Done — term report by subject with class comparison and trends, attendance, homework, online learning, advice; parents, students, staff, print and API; 385 tests passing |
| 56 | Weekly family summary | Done — weekly message per child with attendance, marks, homework, online learning, coming tests and notes; This week page and API; school and guardian settings; 388 tests passing |
| 57 | School question bank | Done — shared bank by subject, grade, topic and difficulty; keep quiz questions; add to quizzes by hand or at random; results per question; 391 tests passing |
