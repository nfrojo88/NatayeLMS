# Nataye LMS — Decision Log

Record each approved product or technical decision here. Use one row per decision. When a **[Proposed]** default in [`BUILD_PLAN.md`](./BUILD_PLAN.md) is approved or replaced, add it below.

| # | Date | Decision | Status | Owner | Rationale | Affected modules |
|---|------|----------|--------|-------|-----------|------------------|
| 1 | 2026-12-11 | Institution type is **School**, covering **Primary and Secondary** education | Confirmed | Product owner | Established in prior requirements (Blueprint §5.1) | All |
| 2 | 2026-12-11 | Platform serves **multiple institutions** (multi-tenant) | Confirmed | Product owner | Blueprint §5.1 | Tenancy, all |
| 3 | 2026-12-11 | Supports **online and physical classroom** learning | Confirmed | Product owner | Blueprint §5.1 | Learning content, Attendance |
| 4 | 2026-12-11 | User groups: **students, instructors, administrators, parents** | Confirmed | Product owner | Blueprint §5.1 | Access, Parent portal |
| 5 | 2026-12-11 | Technology: **PHP / Laravel** | Confirmed | Product owner | Blueprint §1.1 | All |
| 6 | 2026-12-11 | Database baseline: **MySQL 8+** | Confirmed (baseline) | Product owner | Blueprint §6.1 | All |
| 7 | 2026-12-11 | Single database, `school_id` tenancy with global scopes | Proposed | — | Simplest safe option for v1 (Build Plan §3.1) | Tenancy |
| 8 | 2026-12-11 | Frontend: Blade + Livewire + Tailwind | Proposed | — | Server-rendered, easy hosting (Build Plan §2) | UI |
| 9 | 2026-12-11 | Primary keys: `BIGINT UNSIGNED` | Proposed (in use) | — | Laravel default, one convention (Blueprint §6.1) | Database |
| 10 | 2026-12-11 | Laravel **13** (latest stable at project start) | Proposed (in use) | — | Build Plan §2 said "latest stable" | All |
| 11 | 2026-12-11 | Tests use **PHPUnit** instead of Pest | Replaced | — | Pest packages could not be downloaded in the build environment; PHPUnit ships with Laravel. Can switch later | Testing |
| 12 | 2026-12-11 | **Larastan** static analysis deferred | Proposed | — | Same download issue; add in CI when convenient | Code quality |
| 13 | 2026-12-11 | Platform Super Admin is a `users.is_platform_admin` flag, not a school role | Proposed (in use) | — | Platform admins act across schools and have no school membership | Access |
| 14 | 2026-12-11 | Roles with null `school_id` are **system roles** shared by all schools | Proposed (in use) | — | Blueprint §6.2 allows null school_id roles; avoids copying roles per school | Access |
| 15 | 2026-12-11 | **Invite-only accounts**; no public self-registration | Proposed (in use) | — | Schools control who gets access; protects minors' data | Identity |
| 16 | 2026-12-11 | Sign-in by **email** for now; phone sign-in later | Proposed (in use) | — | Schema already has a unique `phone`; SMS is out of v1 | Identity |
| 17 | 2026-12-11 | **System fonts** only; no third-party font downloads | Proposed (in use) | — | Faster on slow networks, no external requests | UI |
| 18 | 2026-12-11 | Schools in `pending` status can sign in to finish setup; `suspended`/`archived` cannot | Proposed (in use) | — | Lets the School Admin set up before activation | Tenancy |
| 19 | 2026-12-11 | "Only one" rules (current year, active enrollment per year, offering per term) are enforced with MySQL **generated columns + unique indexes** | Proposed (in use) | — | The database guarantees the rule even under concurrent requests | Academics |
| 20 | 2026-12-11 | The **Primary (1–8) + Secondary (9–12)** grade template is applied when a school is onboarded | Proposed (in use) | — | Gives schools a working structure on day one; grade range still to be confirmed per curriculum | Academics, Tenancy |
| 21 | 2026-12-11 | A guardian is **reused by email or phone** within a school, so siblings share one guardian record | Proposed (in use) | — | Avoids duplicate parents and gives one portal login per parent | People |
| 22 | 2026-12-11 | Verifying a guardian link with an email **invites the parent** with the `parent` role | Proposed (in use) | — | Portal access only after a staff member verifies the relationship | People, Access |
| 23 | 2026-12-11 | Promotion is **manual** (staff pick students and the target section); no automatic year-end promotion | Proposed (in use) | — | Pass/fail rules depend on Phase 4 results and school policy | Academics |
| 24 | 2026-12-11 | CSV imports are queued and capped at **2,000 rows** per file, with each row in its own transaction | Proposed (in use) | — | Keeps a bad row from blocking the rest; bounded run time | Imports |
| 25 | 2026-12-11 | Added `student_status_changes` table and `class_timetables.class_offering_id` (beyond the Blueprint schema) | Proposed (in use) | — | Status history needs its own rows; timetable periods must point to the subject-teacher offering | People, Timetable |
| 26 | 2026-12-11 | Attendance is one register per **class (subject offering) per day**; `session_label` is kept for a later "several periods a day" option | Proposed (in use) | — | Matches the blueprint's unique key; simplest for teachers | Attendance |
| 27 | 2026-12-11 | After a register is **submitted** the teacher cannot change it; staff with `attendance.approve` correct marks with a required reason, logged in `attendance_change_logs`. Drafts are not counted in summaries | Proposed (in use) | — | No silent changes to official records (Blueprint §5.3 F) | Attendance |
| 28 | 2026-12-11 | **One course per class offering**; sections of the same subject and grade may share a course. Course rosters follow section enrollments automatically (students who leave are marked dropped, progress kept) | Proposed (in use) | — | Teachers write content once; no manual student lists | Learning |
| 29 | 2026-12-11 | Lesson text is **Markdown**; raw HTML is removed and unsafe links are blocked | Proposed (in use) | — | Rich enough for lessons, safe against script injection | Learning |
| 30 | 2026-12-11 | Uploaded files: private disk, allowed types (PDF, Office, images, MP3/MP4), **20 MB** limit, downloaded through **30-minute signed links** plus an access check | Proposed (in use) | — | Files are never public; links expire if shared | Learning, Media |
| 31 | 2026-12-11 | Students are notified about a lesson only the **first time** it is published inside a published module and course | Proposed (in use) | — | Avoids repeat or premature notifications | Learning, Communication |
| 32 | 2026-12-11 | Staff see every announcement; students and parents see their audiences. Class announcements reach the class's students and their **verified** guardians (if they accept notifications). Email goes only to activated accounts | Proposed (in use) | — | Parents see only what relates to their children (Blueprint §5.3 I) | Communication |
| 33 | 2026-12-11 | `notifications` has a `school_id`; queued notifications carry plain values, never school-owned models | Proposed (in use) | — | Each school shows only its own notifications; queue workers run without a current school | Communication, Tenancy |
| 34 | 2026-12-11 | **Direct messages** (`messages`, `message_participants`) deferred to a later phase | Proposed | — | Announcements cover v1 needs; messaging with minors needs moderation rules first | Communication |
| 35 | 2026-12-11 | Times are stored in UTC; "today" for attendance and timetables uses the **school's time zone**. Showing all times in the school's time zone is still to do | Proposed (in use) | — | Correct dates for schools east of UTC | All |

| 36 | 2026-12-11 | Added **`assessment_marks`** (one mark per student per assessment, with "absent") beyond the Blueprint schema; paper marks and finished online quizzes both write to it | Proposed (in use) | — | One place to read marks from, whatever the delivery | Assessment |
| 37 | 2026-12-11 | Term results come from **assessments only** (weighted average of graded or released ones); assignments are practice and are graded separately. Absent or missing marks count as **0**; an assessment can only be finalised when every student has a mark | Proposed (in use) | — | Simple, explainable rule; schools can confirm or change it | Assessment, Grading |
| 38 | 2026-12-11 | Results move together per class and term: **draft → approved → published**. Approving needs `results.approve` and **locks** the class's marks; approved results can go back to draft. After that, marks change only through a correction with a reason, recorded in the audit log | Proposed (in use) | — | No silent changes to official results (Blueprint §5.3 G) | Grading |
| 39 | 2026-12-11 | Teachers can **release assessment marks** to students themselves; term results still need approval | Proposed (in use) | — | Quick feedback on tests without bypassing the results workflow | Assessment |
| 40 | 2026-12-11 | An **A–F percentage scale** (A 90, B 80, C 70, D 60, F 0) is created when a school is onboarded; schools edit it or add others (`grading.manage`, new permission) | Proposed (in use) | — | Works on day one; real bands depend on the curriculum, still to be confirmed | Grading |
| 41 | 2026-12-11 | Report cards are **PDFs built in the background** with `barryvdh/laravel-dompdf`, stored on the private disk, from published results only; published cards are not regenerated | Proposed (in use) | — | Heavy work stays off web requests; official copies don't change | Grading |
| 42 | 2026-12-11 | Online quizzes allow **one attempt**; multiple choice and true/false are marked automatically, short answers too when they match an accepted answer, the rest by the teacher | Proposed (in use) | — | Fair and simple for v1 | Assessment |
| 43 | 2026-12-11 | Parents are **not yet notified** about grades and results; that comes with the parent portal in Phase 5 | Replaced by #45 | — | Parent views and preferences are built in Phase 5 | Communication |

| 44 | 2026-12-11 | Parents see a child only through a **verified** guardian link; grades, coursework, marks and report cards also need the link's `can_view_academic`. Attendance and announcements are visible on every verified link | Proposed (in use) | — | Blueprint §5.3 I; schools can limit a guardian without removing the link | Parent portal |
| 45 | 2026-12-11 | Guardians are notified about **absences**, new assignments and quizzes, released grades and marks, published results and report cards. Each notification names the child and opens the parent portal. Notifications about grades need academic access | Proposed (in use) | — | Replaces Decision #43 | Communication |
| 46 | 2026-12-11 | Notification preferences: in-app notifications are **always kept**; each member can turn **email** off per kind, per school (`school_memberships.notification_preferences_json`) | Proposed (in use) | — | Simple, and nothing important is silently lost | Communication |
| 47 | 2026-12-11 | Reports are built as one table each and shown on screen or exported as **CSV or PDF** from the same data. CSV cells that start like a formula are prefixed with `'` | Proposed (in use) | — | One code path per report; safe to open in spreadsheets | Reporting |
| 48 | 2026-12-11 | Reports need `reports.view`; the **audit log** report needs `school.audit.view` and is filtered by school explicitly (audit logs are not tenant-scoped) | Proposed (in use) | — | Blueprint §6.13: reports apply the same tenant and permission filters | Reporting |
| 49 | 2026-12-11 | Attendance rate counts **late as attended**: (present + late) ÷ all marks | Proposed | — | Common convention; schools may want late counted differently | Reporting, Attendance |
| 50 | 2026-12-11 | The **data retention and consent policy** in `PILOT_READINESS.md` is a draft with proposed periods; automatic deletion jobs are not built yet | Proposed | — | Must be signed off by the school and a legal adviser before real data | Compliance |

## Template

```
| N | YYYY-MM-DD | <decision> | Confirmed / Proposed / Replaced | <owner> | <why> | <modules> |
```
