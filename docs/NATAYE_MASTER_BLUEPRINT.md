# NATAYE --- Master Product, Business Logic & Database Blueprint

**Document version:** 1.0\
**Prepared:** 11 December 2026\
**Purpose:** Consolidate the known Nataye vision, products, decisions,
business rules, proposed architecture, and database designs into one
working reference.

> **Important status note:** This document combines (1) decisions
> explicitly established in prior conversations and (2) recommended
> design proposals created to make the concepts implementable. Proposed
> items are labeled as such; they are not represented as
> already-approved requirements. This is a consolidated blueprint, not
> evidence that any product has already been built or deployed.

------------------------------------------------------------------------

# 1. Executive Summary

**Nataye** is the umbrella product/technology brand discussed across
several digital-product concepts. The known portfolio includes:

1.  **Nataye Smart Education System** --- a broader education ecosystem
    concept.
2.  **Nataye EduTube** --- an educational video-learning platform within
    the education vision.
3.  **Nataye LMS** --- a multi-institution learning management system
    for primary and secondary schools, supporting both online and
    physical classroom learning.
4.  **Nataye Tech** --- a configurable/licensing platform for
    business-management software, with a jewelry-store system as the
    first target and a supermarket-management system as a later target.
5.  **Nataye Budget** --- a Flutter mobile budgeting application using
    Supabase.

The common product direction is to create practical, modular digital
systems that can serve multiple organizations and user roles. The
products are related by brand and possible shared platform capabilities,
but they should not automatically share one database. Each product
should have clear ownership of its data, security boundaries, and
release lifecycle.

## 1.1 Known technology choices

  -----------------------------------------------------------------------
  Product / area                      Known or discussed technology
  ----------------------------------- -----------------------------------
  Nataye LMS                          PHP / Laravel

  Nataye LMS database                 MySQL is the documented baseline
                                      proposal

  Nataye Budget                       Flutter + Supabase

  Nataye Tech                         Licensing platform concept; exact
                                      implementation stack not confirmed

  Smart Education / EduTube           Concept established; implementation
                                      stack not confirmed
  -----------------------------------------------------------------------

## 1.2 Product principles (recommended)

-   Multi-tenant data isolation wherever multiple schools or businesses
    use one installation.
-   Role-based access control (RBAC), with permissions enforced on the
    server.
-   Modular architecture so modules can be enabled by product,
    institution, or subscription.
-   Auditable changes to sensitive records.
-   Responsive interfaces for desktop, tablet, and mobile.
-   Localization-ready design, including English and future language
    support.
-   Real production data and transparent empty states; avoid fake
    dashboard figures.
-   Secure authentication, authorization, validation, backups, and
    recovery procedures.

------------------------------------------------------------------------

# 2. What Is Confirmed vs. What Is Proposed

## 2.1 Explicitly established in prior discussions

### Nataye LMS

-   It is a new LMS concept.
-   PHP / Laravel is the intended technology direction.
-   The goal is to create complete system documentation.
-   Institution type: **School**, covering **Primary and Secondary**
    education.
-   Scope: **Multiple institutions**.
-   Learning method: **Online and physical classroom learning**.
-   Main user groups: **Students, instructors, administrators, and
    parents**.
-   A complete SRS and database design were requested.

### Nataye Smart Education System

-   A broader digital learning ecosystem concept.
-   Includes an educational video platform called **Nataye EduTube**.
-   Envisioned capabilities include student, parent, and school
    experiences, LMS functionality, an AI tutor, multilingual support,
    and a future school super-app direction.

### Nataye Tech

-   A licensing platform concept with selectable dashboards /
    business-system experiences.
-   First target discussed: a local jewelry store.
-   A supermarket management system was identified as a subsequent
    target.

### Nataye Budget

-   A mobile smart-budget application.
-   Technology: **Flutter + Supabase**.
-   Planned onboarding: three introductory pages.
-   Login should display the signed-in user's real data, not demo data.
-   Main money features discussed: income, expenses, bank transfers,
    bank accounts, and on-hand cash.

## 2.2 Proposed in this blueprint (requires product-owner approval)

The following are engineering recommendations, not confirmed user
decisions: - A shared Nataye identity / account service across
products. - A central subscription and license service for Nataye
Tech. - A particular set of database tables, columns, constraints,
workflows, and status values. - Exact pricing, billing periods, payment
providers, tax rules, and subscription tiers. - Exact LMS grading
scales, school calendar rules, attendance policies, and promotion
rules. - Exact Budget categories, recurring transaction rules,
multi-currency behavior, and bank integrations. - Any integration or
data-sharing between EduTube, LMS, Tech, and Budget.

------------------------------------------------------------------------

# 3. Nataye Brand and Product Portfolio

## 3.1 Brand structure

**Recommended brand architecture**

-   **Nataye** --- parent technology brand.
    -   **Nataye Education**
        -   Nataye Smart Education System
        -   Nataye LMS
        -   Nataye EduTube
        -   Future AI Tutor / School Super App
    -   **Nataye Tech**
        -   Business software licensing and product access
        -   Jewelry Store Management
        -   Supermarket Management
        -   Future configurable business systems
    -   **Nataye Budget**
        -   Personal budgeting and money-management mobile app

This is a recommended naming structure. The exact legal/company
structure, ownership, and trademark status have not been established in
the available project history.

## 3.2 Shared platform capabilities (recommended)

These could eventually be shared services, but should be introduced only
when there is a real operational need:

-   Identity and authentication
-   Organization / tenant management
-   Role and permission management
-   Subscription and license management
-   Notifications
-   File and media storage
-   Audit logging
-   Payment integration
-   Reporting and analytics
-   Localization

A shared service must not create accidental access between unrelated
customers or products. For an initial release, independent product
databases and authentication boundaries may be simpler and safer.

------------------------------------------------------------------------

# 4. Nataye Smart Education System

## 4.1 Vision

A digital education ecosystem connecting schools, students, parents, and
instructors. The wider concept aims to combine structured school
administration and learning with digital learning content, AI-assisted
learning, and multilingual access.

## 4.2 Known concept modules

1.  **School platform** --- school-facing administration and learning.
2.  **LMS** --- courses, lessons, learning resources, assignments,
    exams, grades, and progress.
3.  **Nataye EduTube** --- educational video discovery and viewing.
4.  **Student experience** --- access to classes, learning content,
    tasks, results, and progress.
5.  **Parent experience** --- visibility into a child's attendance,
    academic progress, announcements, and school communication.
6.  **Instructor experience** --- teaching resources, classroom
    activities, assignments, assessments, and learner progress.
7.  **AI tutor** --- a future assistant for explanations, guided
    practice, and learning support.
8.  **Multilingual support** --- a future capability for learning and
    navigation in multiple languages.
9.  **School super app** --- a longer-term unified experience for
    school-related activities.

## 4.3 Proposed business logic

-   A school registers and receives an organization account.
-   A school administrator configures academic years, terms, grades,
    sections, subjects, staff, and learners.
-   Administrators enroll learners into the correct grade and section.
-   Instructors receive assignments to classes and subjects.
-   Instructors publish learning resources and activities.
-   Students access learning materials online or participate in physical
    classes.
-   Instructors record attendance, assessments, and grades.
-   Parents are linked to one or more students through verified guardian
    relationships.
-   Parents can view only the students linked to them and only the
    information allowed by school policy.
-   EduTube content can be organized by subject, grade, topic, language,
    and curriculum alignment.
-   AI tutor responses should be age-appropriate, curriculum-aware where
    configured, and clearly identified as AI-generated.
-   Schools control which features are enabled for their institution.

## 4.4 Suggested high-level data domains

-   Institutions and campuses
-   Users and memberships
-   Students, guardians, and staff
-   Academic years, terms, grades, sections, subjects
-   Class and subject assignments
-   Enrollment
-   Timetables and attendance
-   Courses, modules, lessons, resources
-   Assignments, submissions, exams, questions, results
-   Grades and report cards
-   Announcements and messages
-   Video library and viewing progress
-   AI tutor sessions (with privacy controls)
-   Audit and activity logs

The detailed LMS schema is in Section 5.

------------------------------------------------------------------------

# 5. Nataye LMS --- Product Requirements and Business Logic

## 5.1 Product definition

Nataye LMS is a multi-institution learning management system for primary
and secondary schools. It supports online learning and physical
classroom learning in one platform.

### Confirmed requirements

  -----------------------------------------------------------------------
  Requirement                         Decision
  ----------------------------------- -----------------------------------
  Institution type                    School

  Education levels                    Primary and Secondary

  Deployment scope                    Multiple institutions

  Learning methods                    Online and physical classroom

  Main user groups                    Students, instructors,
                                      administrators, parents

  Technology direction                PHP / Laravel

  Database baseline                   MySQL (recommended baseline in
                                      prior documentation)
  -----------------------------------------------------------------------

## 5.2 Proposed user roles

The confirmed user groups can be implemented with these more specific
roles:

-   **Platform Super Admin** --- manages the overall Nataye LMS platform
    and tenant lifecycle.
-   **School Owner / School Admin** --- manages one school and its
    configuration.
-   **Registrar** --- manages student records, admissions, and
    enrollment.
-   **Academic Director** --- manages academic structure and academic
    oversight.
-   **Instructor / Teacher** --- manages assigned classes, lessons,
    attendance, assignments, and grading.
-   **Student** --- accesses own classes, learning content, tasks, and
    results.
-   **Parent / Guardian** --- accesses linked children's information.
-   **Librarian / Content Manager** --- optional role for learning
    resources.
-   **Accountant / Finance Officer** --- optional future role if school
    fees are included.

Do not grant permissions based only on a role name in the interface.
Every protected action must be checked on the server.

## 5.3 Main modules

### A. Institution and tenant management

-   Register and activate schools.
-   Maintain school profile, logo, contact information, and settings.
-   Support multiple campuses if enabled.
-   Isolate records by `school_id`.
-   Configure academic levels, grading rules, and local calendars.

### B. User and access management

-   User accounts and secure login.
-   School membership and role assignments.
-   Password reset and account activation.
-   Optional multi-factor authentication.
-   Account suspension and access revocation.
-   Parent-to-student relationship verification.

### C. Student information

-   Student profile and admission number.
-   Enrollment history.
-   Guardian links.
-   Grade and section placement.
-   Status history (applicant, active, transferred, graduated,
    withdrawn).
-   Privacy controls for personal data.

### D. Academic structure

-   Academic years and terms.
-   Education levels, grades, sections, and subjects.
-   Subject offerings per grade / section.
-   Teacher assignments.
-   Class timetables.

### E. Teaching and learning

-   Courses and course sections.
-   Modules and lessons.
-   Text, documents, links, and video resources.
-   Online and classroom learning sessions.
-   Student learning progress.
-   Publishing controls and due dates.

### F. Attendance

-   Daily or period-based attendance.
-   Present, absent, late, excused, and other school-defined states.
-   Teacher submission and administrator correction workflow.
-   Parent visibility according to school policy.
-   Attendance summaries and reports.

### G. Assignments

-   Instructor creates assignment.
-   Assignment is assigned to a class or selected learners.
-   Student submits text or files before the deadline.
-   Instructor reviews and grades the submission.
-   Student sees feedback and grade.
-   Late submissions follow school configuration.

### H. Exams and grading

-   Exam creation and scheduling.
-   Questions and answer options where online testing is enabled.
-   Manual or automatic marking depending on question type.
-   Grade entry and moderation.
-   Configurable grading scale.
-   Report cards and academic summaries.

### I. Parent portal

-   Link guardian accounts to students.
-   Show permitted attendance, grades, assignments, announcements, and
    progress.
-   Support more than one child per parent.
-   Prevent access to unrelated students.

### J. Communication

-   School announcements.
-   Class announcements.
-   Direct or group messages if enabled.
-   Notification preferences.
-   In-app and email notifications; SMS/push can be future integrations.

### K. Reports

-   Enrollment reports.
-   Attendance summaries.
-   Assignment completion.
-   Assessment and grade reports.
-   Class and subject performance.
-   Student progress.
-   Audit and administrative reports.

## 5.4 Key workflows

### School onboarding

1.  Platform administrator creates or approves a school.
2.  System creates the tenant record.
3.  School administrator account is invited or activated.
4.  School profile and settings are completed.
5.  Academic year, terms, grades, sections, and subjects are configured.
6.  Staff and students are imported or registered.
7.  Teachers are assigned to class/subject offerings.
8.  School opens the academic year.

### Student admission and enrollment

1.  Registrar creates an applicant/student record.
2.  Required admission information is validated.
3.  Registrar selects academic year, grade, and section.
4.  System checks for duplicate admission number and conflicting active
    enrollment.
5.  Enrollment is created.
6.  Guardian relationships are added and verified.
7.  Student account is activated or invitation is sent.

### Teaching workflow

1.  Teacher signs in.
2.  System loads only the teacher's assigned offerings.
3.  Teacher prepares course modules and lessons.
4.  Teacher publishes learning materials.
5.  Students in the assigned class can access the content.
6.  Teacher records classroom attendance and learning activities.
7.  Learning progress is updated from supported student actions.

### Assignment workflow

1.  Teacher creates assignment and sets class, instructions, due date,
    and allowed submission type.
2.  Assignment is published.
3.  Enrolled students receive a notification.
4.  Student submits work.
5.  System records submission timestamp and version.
6.  Teacher grades and gives feedback.
7.  Student and authorized parent can view released results.

### Exam and report-card workflow

1.  Authorized teacher creates an assessment.
2.  Assessment is scheduled and assigned to a class.
3.  Students complete the assessment or sit a physical exam.
4.  Teacher records or reviews marks.
5.  Marks are validated against the grading rules.
6.  Authorized staff approve / publish results.
7.  Report card is generated from released results.

### Parent access workflow

1.  Parent account is created.
2.  School verifies guardian relationship.
3.  Parent is linked to one or more student records.
4.  Parent signs in.
5.  System resolves only verified linked students.
6.  Parent views allowed records and receives permitted notifications.

## 5.5 Important business rules

-   Every school-owned record must be associated with a school / tenant.
-   A user may belong to more than one school only if explicitly
    supported through separate memberships.
-   A teacher can access only assigned classes, subjects, and learners,
    unless granted an additional administrative permission.
-   A student can access only their own profile, enrollment, classes,
    submissions, and released results.
-   A parent can access only verified linked children.
-   A school administrator cannot access another school's records.
-   Academic year and enrollment status must be checked before class
    participation.
-   Attendance should not be silently overwritten; corrections should
    record who changed it, when, and why.
-   Published grades should use a controlled correction process and
    audit trail.
-   A submitted assignment should preserve its submission time and,
    where versioning is enabled, prior versions.
-   Deleting a school, student, grade, or assessment with dependent
    records should be restricted or handled through archival / soft
    deletion.
-   File uploads must be validated for type, size, ownership, and
    malware risk.
-   Reports must apply the same tenant and permission filters as normal
    screens.
-   Time zones and school calendar settings should be configurable.
-   Grade calculations must be configurable rather than hard-coded to
    one national grading system.

------------------------------------------------------------------------

# 6. Nataye LMS --- Proposed Database Design

## 6.1 Database conventions

Recommended baseline: **MySQL 8+**, InnoDB, UTF-8 (`utf8mb4`), Laravel
migrations, foreign keys, and indexed tenant keys.

Conventions: - Primary keys: `BIGINT UNSIGNED` or UUID/ULID. Choose one
convention consistently. - `created_at`, `updated_at` on mutable
entities. - `deleted_at` only where soft deletion is appropriate. -
`school_id` on tenant-owned records. - Use foreign keys for referential
integrity. - Use unique constraints that include `school_id` where
uniqueness is tenant-specific. - Store money in integer minor units or
`DECIMAL`, never floating point. - Store timestamps in UTC and render in
the school's configured timezone. - Store uploaded files outside public
executable directories; database stores metadata and storage keys. - Do
not store passwords in plaintext; use Laravel's password hashing.

## 6.2 Core identity and tenancy tables

### `schools`

-   `id` PK
-   `name`
-   `code` UNIQUE
-   `slug` UNIQUE
-   `email`, `phone`
-   `website`
-   `logo_path`
-   `address`, `city`, `country`
-   `timezone`
-   `status` (pending, active, suspended, archived)
-   `settings_json`
-   timestamps, optional `deleted_at`

### `campuses`

-   `id` PK
-   `school_id` FK → schools
-   `name`, `code`
-   `address`
-   `status`
-   timestamps
-   UNIQUE (`school_id`, `code`)

### `users`

-   `id` PK
-   `name`
-   `email` nullable / unique according to login policy
-   `phone` nullable
-   `password`
-   `email_verified_at`
-   `phone_verified_at`
-   `status`
-   `last_login_at`
-   timestamps

### `school_memberships`

-   `id` PK
-   `school_id` FK
-   `user_id` FK
-   `campus_id` nullable FK
-   `membership_status`
-   `joined_at`
-   timestamps
-   UNIQUE (`school_id`, `user_id`)

### `roles`

-   `id` PK
-   `school_id` nullable (null for platform-level roles)
-   `name`
-   `code`
-   `description`
-   `is_system`
-   timestamps

### `permissions`

-   `id` PK
-   `name`
-   `code` UNIQUE
-   `module`
-   `description`

### `role_permissions`

-   `role_id` FK
-   `permission_id` FK
-   composite PK (`role_id`, `permission_id`)

### `membership_roles`

-   `membership_id` FK
-   `role_id` FK
-   composite PK (`membership_id`, `role_id`)

### `user_sessions` (optional if not using framework session storage)

-   `id` PK
-   `user_id` FK
-   `session_token_hash`
-   `ip_address`
-   `user_agent`
-   `last_activity_at`
-   `expires_at`

## 6.3 People and student records

### `students`

-   `id` PK
-   `school_id` FK
-   `user_id` nullable FK
-   `campus_id` nullable FK
-   `admission_number`
-   `first_name`, `middle_name`, `last_name`
-   `date_of_birth`
-   `gender` (only if institution requires it)
-   `photo_path`
-   `admission_date`
-   `status`
-   timestamps
-   UNIQUE (`school_id`, `admission_number`)

### `guardians`

-   `id` PK
-   `school_id` FK
-   `user_id` nullable FK
-   `full_name`
-   `email`, `phone`
-   `address`
-   timestamps

### `student_guardians`

-   `id` PK
-   `school_id` FK
-   `student_id` FK
-   `guardian_id` FK
-   `relationship`
-   `is_primary`
-   `can_pick_up`
-   `can_view_academic`
-   `can_receive_notifications`
-   timestamps
-   UNIQUE (`student_id`, `guardian_id`)

### `staff_profiles`

-   `id` PK
-   `school_id` FK
-   `user_id` FK
-   `employee_number`
-   `job_title`
-   `employment_status`
-   `hire_date`
-   timestamps
-   UNIQUE (`school_id`, `employee_number`)

## 6.4 Academic structure

### `academic_years`

-   `id` PK
-   `school_id` FK
-   `name`
-   `start_date`, `end_date`
-   `status` (planned, active, completed, archived)
-   `is_current`
-   timestamps
-   UNIQUE (`school_id`, `name`)

### `terms`

-   `id` PK
-   `school_id` FK
-   `academic_year_id` FK
-   `name`
-   `start_date`, `end_date`
-   `sequence`
-   `status`
-   timestamps

### `education_levels`

-   `id` PK
-   `school_id` FK
-   `name` (e.g. Primary, Secondary)
-   `code`
-   `sequence`

### `grades`

-   `id` PK
-   `school_id` FK
-   `education_level_id` FK
-   `name`
-   `grade_number`
-   `sequence`
-   `status`

### `sections`

-   `id` PK
-   `school_id` FK
-   `academic_year_id` FK
-   `grade_id` FK
-   `name` (e.g. A, B)
-   `capacity`
-   `room`
-   `status`
-   UNIQUE (`school_id`, `academic_year_id`, `grade_id`, `name`)

### `subjects`

-   `id` PK
-   `school_id` FK
-   `name`
-   `code`
-   `description`
-   `status`
-   UNIQUE (`school_id`, `code`)

### `class_offerings`

Represents a subject taught to a particular section in an academic
year. - `id` PK - `school_id` FK - `academic_year_id` FK - `term_id`
nullable FK - `grade_id` FK - `section_id` FK - `subject_id` FK -
`teacher_membership_id` nullable FK → school_memberships - `status` -
timestamps

### `enrollments`

-   `id` PK
-   `school_id` FK
-   `student_id` FK
-   `academic_year_id` FK
-   `grade_id` FK
-   `section_id` FK
-   `enrollment_date`
-   `status` (active, transferred, completed, withdrawn)
-   `exit_date` nullable
-   timestamps
-   Index (`school_id`, `academic_year_id`, `section_id`)
-   Add a rule / constraint to prevent more than one active enrollment
    for the same student in the same academic year.

### `class_timetables`

-   `id` PK
-   `school_id` FK
-   `academic_year_id` FK
-   `section_id` FK
-   `day_of_week`
-   `starts_at`, `ends_at`
-   `subject_id` FK
-   `teacher_membership_id` FK
-   `room`
-   timestamps

## 6.5 Attendance

### `attendance_sessions`

-   `id` PK
-   `school_id` FK
-   `class_offering_id` FK
-   `attendance_date`
-   `session_label` nullable
-   `recorded_by_membership_id` FK
-   `status` (draft, submitted, approved)
-   timestamps
-   UNIQUE (`class_offering_id`, `attendance_date`, `session_label`)

### `attendance_records`

-   `id` PK
-   `school_id` FK
-   `attendance_session_id` FK
-   `student_id` FK
-   `status` (present, absent, late, excused)
-   `minutes_late` nullable
-   `remarks` nullable
-   `marked_by_membership_id` FK
-   timestamps
-   UNIQUE (`attendance_session_id`, `student_id`)

### `attendance_change_logs`

-   `id` PK
-   `school_id` FK
-   `attendance_record_id` FK
-   `old_status`, `new_status`
-   `reason`
-   `changed_by_user_id` FK
-   `changed_at`

## 6.6 LMS content and learning progress

### `courses`

-   `id` PK
-   `school_id` FK
-   `title`
-   `description`
-   `subject_id` nullable FK
-   `grade_id` nullable FK
-   `created_by_membership_id` FK
-   `visibility`
-   `status` (draft, published, archived)
-   timestamps

### `course_sections`

-   `id` PK
-   `school_id` FK
-   `course_id` FK
-   `class_offering_id` nullable FK
-   `name`
-   `start_date`, `end_date`
-   `status`

### `course_enrollments`

-   `id` PK
-   `school_id` FK
-   `course_section_id` FK
-   `student_id` FK
-   `enrolled_at`
-   `status`
-   UNIQUE (`course_section_id`, `student_id`)

### `modules`

-   `id` PK
-   `school_id` FK
-   `course_id` FK
-   `title`
-   `description`
-   `sequence`
-   `is_published`

### `lessons`

-   `id` PK
-   `school_id` FK
-   `module_id` FK
-   `title`
-   `content_type` (text, video, file, link, mixed)
-   `content_body` nullable
-   `video_id` nullable FK
-   `sequence`
-   `estimated_minutes`
-   `is_published`
-   `published_at`

### `learning_resources`

-   `id` PK
-   `school_id` FK
-   `uploaded_by_user_id` FK
-   `title`
-   `resource_type`
-   `storage_key`
-   `mime_type`
-   `file_size`
-   `visibility`
-   timestamps

### `lesson_resources`

-   `lesson_id` FK
-   `resource_id` FK
-   composite PK (`lesson_id`, `resource_id`)

### `lesson_progress`

-   `id` PK
-   `school_id` FK
-   `lesson_id` FK
-   `student_id` FK
-   `status` (not_started, in_progress, completed)
-   `progress_percent`
-   `started_at`, `completed_at`
-   `last_accessed_at`
-   UNIQUE (`lesson_id`, `student_id`)

## 6.7 Assignments and submissions

### `assignments`

-   `id` PK
-   `school_id` FK
-   `course_section_id` nullable FK
-   `class_offering_id` nullable FK
-   `title`
-   `instructions`
-   `available_at`
-   `due_at`
-   `max_score`
-   `submission_type`
-   `allow_late`
-   `status` (draft, published, closed)
-   `created_by_membership_id` FK
-   timestamps

### `assignment_targets` (optional for selected students / groups)

-   `id` PK
-   `school_id` FK
-   `assignment_id` FK
-   `student_id` FK

### `assignment_submissions`

-   `id` PK
-   `school_id` FK
-   `assignment_id` FK
-   `student_id` FK
-   `submitted_at`
-   `text_response`
-   `status` (submitted, late, returned, graded)
-   `attempt_number`
-   timestamps
-   UNIQUE (`assignment_id`, `student_id`, `attempt_number`)

### `submission_files`

-   `id` PK
-   `school_id` FK
-   `submission_id` FK
-   `storage_key`
-   `original_filename`
-   `mime_type`
-   `file_size`

### `assignment_grades`

-   `id` PK
-   `school_id` FK
-   `submission_id` FK
-   `grader_membership_id` FK
-   `score`
-   `feedback`
-   `graded_at`
-   `released_at`

## 6.8 Exams, grading, and report cards

### `assessments`

-   `id` PK
-   `school_id` FK
-   `class_offering_id` FK
-   `term_id` FK
-   `title`
-   `assessment_type` (quiz, test, exam, project, practical)
-   `max_score`
-   `weight`
-   `scheduled_at`
-   `status` (draft, scheduled, completed, graded, published)
-   `created_by_membership_id` FK

### `assessment_questions`

-   `id` PK
-   `school_id` FK
-   `assessment_id` FK
-   `question_type`
-   `question_text`
-   `points`
-   `sequence`
-   `options_json` nullable
-   `answer_key_json` nullable (restrict access)

### `assessment_attempts`

-   `id` PK
-   `school_id` FK
-   `assessment_id` FK
-   `student_id` FK
-   `started_at`, `submitted_at`
-   `status`
-   `total_score` nullable

### `assessment_answers`

-   `id` PK
-   `school_id` FK
-   `attempt_id` FK
-   `question_id` FK
-   `answer_json`
-   `score_awarded` nullable
-   `feedback` nullable

### `grading_scales`

-   `id` PK
-   `school_id` FK
-   `name`
-   `is_default`
-   `status`

### `grading_scale_bands`

-   `id` PK
-   `school_id` FK
-   `grading_scale_id` FK
-   `label`
-   `min_percent`
-   `max_percent`
-   `grade_point` nullable
-   `remark`

### `student_subject_results`

-   `id` PK
-   `school_id` FK
-   `student_id` FK
-   `class_offering_id` FK
-   `term_id` FK
-   `raw_score`
-   `maximum_score`
-   `percentage`
-   `grade_label`
-   `teacher_remark`
-   `status` (draft, approved, published)

### `report_cards`

-   `id` PK
-   `school_id` FK
-   `student_id` FK
-   `academic_year_id` FK
-   `term_id` FK
-   `generated_at`
-   `published_at`
-   `status`

### `report_card_items`

-   `id` PK
-   `school_id` FK
-   `report_card_id` FK
-   `subject_id` FK
-   `score`
-   `grade_label`
-   `remark`

## 6.9 Communication and notifications

### `announcements`

-   `id` PK
-   `school_id` FK
-   `campus_id` nullable FK
-   `title`
-   `body`
-   `audience_type`
-   `published_at`
-   `expires_at`
-   `created_by_user_id` FK
-   `status`

### `announcement_targets` (optional)

-   `announcement_id` FK
-   `target_type`
-   `target_id`

### `messages`

-   `id` PK
-   `school_id` FK
-   `sender_user_id` FK
-   `conversation_id`
-   `body`
-   `sent_at`
-   `status`

### `message_participants`

-   `conversation_id`
-   `user_id` FK
-   `last_read_at`

### `notifications`

-   `id` PK
-   `school_id` nullable FK
-   `user_id` FK
-   `type`
-   `title`
-   `body`
-   `data_json`
-   `read_at`
-   timestamps

## 6.10 EduTube / video learning data

If EduTube is integrated into the LMS, use a shared content model with
clear ownership and publication rights.

### `videos`

-   `id` PK
-   `owner_school_id` nullable FK
-   `title`
-   `description`
-   `video_provider`
-   `provider_video_id` or `storage_key`
-   `thumbnail_path`
-   `duration_seconds`
-   `language_code`
-   `visibility` (private, school, public)
-   `status` (processing, draft, published, blocked)
-   `created_by_user_id` FK
-   timestamps

### `video_categories`

-   `id` PK
-   `name`
-   `parent_id` nullable FK
-   `slug`

### `video_category_links`

-   `video_id` FK
-   `category_id` FK
-   composite PK (`video_id`, `category_id`)

### `video_learning_metadata`

-   `id` PK
-   `video_id` FK
-   `education_level`
-   `grade_id` nullable FK
-   `subject_id` nullable FK
-   `topic`
-   `curriculum_reference`

### `video_watch_progress`

-   `id` PK
-   `video_id` FK
-   `user_id` FK
-   `last_position_seconds`
-   `completed`
-   `last_watched_at`
-   UNIQUE (`video_id`, `user_id`)

## 6.11 AI tutor (future module)

### `ai_tutor_sessions`

-   `id` PK
-   `school_id` FK
-   `user_id` FK
-   `course_id` nullable FK
-   `started_at`, `ended_at`
-   `safety_status`
-   `retention_expires_at`

### `ai_tutor_messages`

-   `id` PK
-   `session_id` FK
-   `sender_type` (user, assistant, system)
-   `message_content`
-   `created_at`
-   `model_metadata_json` nullable

Store only what is necessary. Define school/parent consent, retention,
access, deletion, and child-safety policies before enabling AI chat for
minors. Do not use student conversations for unrelated purposes without
an explicit lawful basis and clear consent.

## 6.12 Audit and system operations

### `audit_logs`

-   `id` PK
-   `school_id` nullable FK
-   `actor_user_id` nullable FK
-   `action`
-   `entity_type`
-   `entity_id`
-   `old_values_json`
-   `new_values_json`
-   `ip_address`
-   `user_agent`
-   `created_at`

### `imports`

-   `id` PK
-   `school_id` FK
-   `import_type`
-   `file_path`
-   `status`
-   `summary_json`
-   `created_by_user_id` FK
-   timestamps

### `integration_events` (optional)

-   `id` PK
-   `school_id` nullable FK
-   `provider`
-   `event_type`
-   `payload_json`
-   `processed_at`
-   `status`

## 6.13 Relationship overview

``` text
schools
 ├── campuses
 ├── school_memberships ── users
 │    ├── membership_roles ── roles ── role_permissions ── permissions
 │    └── staff_profiles
 ├── students ── student_guardians ── guardians
 │    └── enrollments ── academic_years / grades / sections
 ├── academic_years ── terms
 ├── grades ── sections
 ├── subjects ── class_offerings ── teacher membership
 │                         └── attendance_sessions ── attendance_records
 ├── courses ── course_sections ── course_enrollments
 │       └── modules ── lessons ── lesson_resources
 │                         └── lesson_progress
 ├── assignments ── assignment_submissions ── assignment_grades
 ├── assessments ── assessment_questions
 │              └── assessment_attempts ── assessment_answers
 ├── grading_scales ── grading_scale_bands
 ├── report_cards ── report_card_items
 ├── announcements / messages / notifications
 └── audit_logs
```

## 6.14 Essential indexes and constraints

At minimum: - Index every tenant-owned table on `school_id`. - Composite
indexes for common tenant queries, e.g. (`school_id`,
`academic_year_id`, `status`). - Unique (`school_id`,
`admission_number`) for students. - Unique (`school_id`,
`employee_number`) for staff. - Unique (`school_id`, `academic_year_id`,
`grade_id`, `section_name`) for sections. - Unique (`course_section_id`,
`student_id`) for course enrollment. - Unique (`attendance_session_id`,
`student_id`) for attendance. - Foreign keys should prevent orphaned
records. - Validate that referenced entities belong to the same school.
A normal foreign key alone does not always enforce tenant consistency;
use composite unique keys / composite foreign keys where practical, and
always enforce tenant ownership in application services. - Add indexes
for date-based attendance, due dates, publication status, and student
result lookups.

## 6.15 Recommended Laravel architecture

Suggested modules / domains: - `Identity` - `Tenancy` -
`SchoolAdministration` - `People` - `Academics` - `Timetable` -
`Attendance` - `LearningContent` - `Assignments` - `Assessments` -
`Grading` - `ParentPortal` - `Communication` - `Reporting` - `Media` -
`Audit`

Recommended implementation: - Laravel policies / gates for
authorization. - Form Requests for input validation. - Services /
actions for multi-step business workflows. - Events and queued jobs for
notifications, report generation, imports, and media processing. -
Database transactions for enrollment, grading publication, and other
multi-record operations. - API resources for stable frontend
responses. - Automated tests for tenant isolation and role permissions.

------------------------------------------------------------------------

# 7. Nataye EduTube

## 7.1 Product purpose

An educational video platform intended to make learning videos
discoverable and useful for students and educators. It is part of the
wider Smart Education vision.

## 7.2 Proposed user roles

-   Platform administrator
-   Content administrator / moderator
-   Educator / verified contributor
-   Student / viewer
-   Parent / guardian (optional supervisory access)

## 7.3 Proposed business logic

1.  A content creator submits or uploads a video.
2.  The platform validates format, metadata, rights, and safety.
3.  Content enters moderation / review if required.
4.  Approved content is published with title, description, subject,
    grade, language, and tags.
5.  Learners browse by subject, grade, topic, and language.
6.  A learner watches content and viewing progress is saved.
7.  Educators may attach approved videos to lessons or course modules.
8.  Users can report inappropriate or inaccurate content.
9.  Moderators review reports and can restrict, remove, or restore
    content.
10. Analytics provide aggregate engagement data while protecting student
    privacy.

## 7.4 Proposed additional tables

-   `creator_profiles`
-   `video_reviews`
-   `video_reports`
-   `video_tags`
-   `video_tag_links`
-   `video_play_events` (privacy-conscious event retention)
-   `content_rights_records`
-   `video_subtitles`
-   `video_playlists`
-   `playlist_items`

## 7.5 Safety and rights

-   Verify ownership or permission to distribute content.
-   Provide copyright complaint and takedown workflow.
-   Moderate content appropriate for minors.
-   Do not expose children's personal data publicly.
-   Provide reporting and appeal processes.
-   Use secure streaming / storage controls for private school content.

------------------------------------------------------------------------

# 8. Nataye Tech --- Business Software Licensing Platform

## 8.1 Known concept

Nataye Tech is a licensing platform concept with selectable dashboards /
business software experiences. The first target discussed was a local
jewelry store, followed by a supermarket management system.

The exact implementation stack, pricing, license duration, and final
product modules have not yet been confirmed.

## 8.2 Proposed business model

Nataye Tech can provide business software to multiple customer
organizations. Each customer receives a tenant account and a license
that controls which product and modules they can use.

Possible commercial model (proposal): - Per-business subscription. -
Product-specific plans. - Monthly / annual billing. - Optional paid
modules. - Trial period. - License renewal, suspension, and
cancellation. - Optional support / onboarding package.

These are options for product planning, not established prices or
commitments.

## 8.3 Core platform modules

1.  Customer / organization registration.
2.  Product catalog (Jewelry, Supermarket, future products).
3.  Plan and module catalog.
4.  License issuance and validation.
5.  Subscription and renewal.
6.  Payment records and invoices.
7.  Tenant provisioning.
8.  User, role, and branch management.
9.  Feature entitlements.
10. Usage / license audit.
11. Support and system notifications.

## 8.4 Proposed license lifecycle

``` text
Customer registers
      |
Organization is verified
      |
Customer selects product and plan
      |
Payment / trial approval
      |
License is issued
      |
Tenant and modules are provisioned
      |
License validated at login / API access
      |
Active use and periodic validation
      |
Renewal due? ---- No ----> Continue service
      |
     Yes
      |
Payment received? -- Yes --> Extend license
      |
      No
      |
Grace period (if configured)
      |
Suspend / restrict access according to policy
```

## 8.5 Proposed business rules

-   A license belongs to one customer organization and one product.
-   A license grants only the features included in its plan or explicit
    add-ons.
-   A tenant must not access another tenant's business records.
-   License validation must be server-side; hiding a menu is not
    sufficient enforcement.
-   License changes must be audited.
-   A failed payment should not silently delete customer data.
-   Suspension should restrict business operations according to a
    documented policy while preserving data.
-   Renewal should extend the current entitlement rather than create
    conflicting active licenses.
-   Offline operation, if required, needs a secure time-limited cached
    entitlement design.
-   The platform should provide a clear export / offboarding policy.

## 8.6 Proposed licensing database

### `organizations`

-   `id` PK
-   `name`
-   `legal_name`
-   `registration_number` nullable
-   `email`, `phone`
-   `address`
-   `status`
-   timestamps

### `organization_users`

-   `id` PK
-   `organization_id` FK
-   `user_id` FK
-   `role_id` FK
-   `status`
-   UNIQUE (`organization_id`, `user_id`)

### `products`

-   `id` PK
-   `name`
-   `code` UNIQUE
-   `description`
-   `status`

Examples: `JEWELRY`, `SUPERMARKET`.

### `modules`

-   `id` PK
-   `product_id` FK
-   `name`
-   `code`
-   `description`
-   `is_core`

### `plans`

-   `id` PK
-   `product_id` FK
-   `name`
-   `code`
-   `billing_period` (monthly, yearly, one_time, trial)
-   `price_amount`
-   `currency`
-   `status`

### `plan_modules`

-   `plan_id` FK
-   `module_id` FK
-   composite PK (`plan_id`, `module_id`)

### `subscriptions`

-   `id` PK
-   `organization_id` FK
-   `product_id` FK
-   `plan_id` FK
-   `status` (trialing, active, past_due, suspended, cancelled, expired)
-   `starts_at`, `ends_at`
-   `auto_renew`
-   timestamps

### `licenses`

-   `id` PK
-   `organization_id` FK
-   `product_id` FK
-   `subscription_id` FK
-   `license_key_hash` (store a hash, not a reusable plaintext key)
-   `issued_at`
-   `expires_at`
-   `status`
-   `last_validated_at`
-   `device_limit` nullable
-   timestamps

### `license_entitlements`

-   `id` PK
-   `license_id` FK
-   `module_id` FK
-   `enabled`
-   `limits_json`
-   UNIQUE (`license_id`, `module_id`)

### `invoices`

-   `id` PK
-   `organization_id` FK
-   `subscription_id` FK
-   `invoice_number`
-   `subtotal`, `tax_amount`, `total_amount`
-   `currency`
-   `status`
-   `issued_at`, `due_at`, `paid_at`

### `payments`

-   `id` PK
-   `invoice_id` FK
-   `provider`
-   `provider_reference`
-   `amount`
-   `currency`
-   `status`
-   `paid_at`
-   `raw_response_json` (restricted access; redact secrets)

### `license_audit_logs`

-   `id` PK
-   `license_id` FK
-   `actor_user_id` nullable FK
-   `event`
-   `details_json`
-   `created_at`

### `tenant_provisioning_jobs`

-   `id` PK
-   `organization_id` FK
-   `product_id` FK
-   `status`
-   `provisioned_at`
-   `error_message`
-   timestamps

## 8.7 Jewelry Store Management --- proposed domain

Potential modules: - Product catalog: jewelry type, metal, purity,
weight, stones, design, SKU. - Inventory: stock by branch / location,
stock movement, stocktake. - Purchasing: suppliers, purchase orders,
goods received. - Sales: quotations, invoices, receipts, returns. -
Customer management. - Repairs / custom orders (if required). - Pricing
and making charges. - Cash, bank, and payment reconciliation. - Reports
and audit.

Important jewelry-specific design note: store metal weight, purity,
stone details, making charges, and sale price as separate fields. Do not
reduce all jewelry inventory to a generic quantity-only stock model.

## 8.8 Supermarket Management --- proposed domain

Potential modules: - Product catalog and barcode. - Categories, units,
brands. - Suppliers and purchasing. - Goods receiving. - Inventory by
branch and warehouse. - Batch / expiry tracking for applicable goods. -
POS sales and returns. - Cashier shifts and cash reconciliation. -
Promotions and price rules. - Stock transfers. - Low-stock alerts. -
Customer / loyalty records (optional). - Reports and audit.

Important supermarket design note: support barcode scanning, units of
measure, stock movement history, expiry dates where relevant, and
high-volume checkout workflows.

## 8.9 Product-specific database separation

Recommended: keep shared licensing tables in the Nataye Tech platform
database, while each business product owns its operational data model.
For example, jewelry transactions should not be forced into supermarket
inventory tables. The license service grants access; the business
application remains responsible for its own business records.

------------------------------------------------------------------------

# 9. Nataye Budget --- Flutter + Supabase

## 9.1 Known product direction

Nataye Budget is a smart budgeting mobile app using Flutter and
Supabase.

Known UI / behavior points: - Three onboarding pages. - Authenticated
login. - The signed-in user must see their own real records, not demo
data. - Income and expense tracking. - Bank transfer support. -
Bank-account and on-hand cash concepts.

## 9.2 Proposed core features

-   User registration and login.
-   Onboarding completion tracking.
-   Dashboard with balances and cash-flow summary.
-   Accounts: cash, bank, wallet, and other user-defined accounts.
-   Income transactions.
-   Expense transactions.
-   Transfers between owned accounts.
-   Categories and subcategories.
-   Budgets by category and period.
-   Transaction history, search, and filters.
-   Monthly reports and charts.
-   Recurring transactions (future).
-   Data export and backup (future).
-   Multi-currency support (confirm requirements before implementation).

## 9.3 Proposed transaction logic

### Income

-   User selects destination account.
-   User enters amount, date, category, and note.
-   System validates positive amount and account ownership.
-   Transaction is saved as income.
-   Account balance increases by the amount.

### Expense

-   User selects source account.
-   User enters amount, date, category, and note.
-   System validates positive amount and sufficient balance if overdraft
    is disabled.
-   Transaction is saved as expense.
-   Account balance decreases by the amount.

### Transfer

A transfer is not income or expense. It moves value between two accounts
owned by the same user. - Select source and destination accounts. -
Source and destination must be different. - Amount must be positive. -
Both accounts must belong to the authenticated user. - Create a transfer
record and two linked ledger entries in one database transaction. -
Source account decreases; destination account increases. - A transfer
must not inflate income or expense reports.

### Balance calculation

Recommended source of truth: - Either calculate balances from ledger
entries, or maintain a cached account balance updated atomically with
ledger entries. - If cached balances are used, provide reconciliation
tests and a repair process. - Never update the account balance
separately from its ledger entries.

## 9.4 Proposed Supabase database

Use Supabase Auth for identity. For each user-owned table, include
`user_id` and enable Row Level Security (RLS).

### `profiles`

-   `id` UUID PK references `auth.users(id)`
-   `display_name`
-   `avatar_url`
-   `preferred_currency`
-   `onboarding_completed_at`
-   timestamps

### `accounts`

-   `id` UUID PK
-   `user_id` UUID FK
-   `name`
-   `account_type` (cash, bank, wallet, other)
-   `institution_name` nullable
-   `currency_code`
-   `opening_balance`
-   `current_balance` (optional cached value)
-   `is_active`
-   timestamps

### `categories`

-   `id` UUID PK
-   `user_id` nullable (null can represent system category)
-   `name`
-   `category_type` (income, expense)
-   `icon`
-   `color`
-   `is_system`
-   timestamps

### `transactions`

-   `id` UUID PK
-   `user_id` UUID FK
-   `account_id` UUID FK
-   `category_id` nullable FK
-   `transaction_type` (income, expense)
-   `amount`
-   `currency_code`
-   `transaction_date`
-   `description`
-   `note`
-   `status`
-   timestamps

### `transfers`

-   `id` UUID PK
-   `user_id` UUID FK
-   `from_account_id` UUID FK
-   `to_account_id` UUID FK
-   `amount`
-   `currency_code`
-   `transfer_date`
-   `description`
-   `status`
-   timestamps

### `ledger_entries`

-   `id` UUID PK
-   `user_id` UUID FK
-   `account_id` UUID FK
-   `transaction_id` nullable FK
-   `transfer_id` nullable FK
-   `entry_type` (credit, debit)
-   `amount`
-   `currency_code`
-   `entry_date`
-   `created_at`

### `budgets`

-   `id` UUID PK
-   `user_id` UUID FK
-   `category_id` FK
-   `name`
-   `amount_limit`
-   `currency_code`
-   `period_type` (weekly, monthly, yearly, custom)
-   `starts_on`, `ends_on`
-   `status`
-   timestamps

### `recurring_rules` (future)

-   `id` UUID PK
-   `user_id` UUID FK
-   `account_id` FK
-   `category_id` nullable FK
-   `transaction_type`
-   `amount`
-   `frequency`
-   `next_run_at`
-   `ends_at`
-   `is_active`

### `notifications`

-   `id` UUID PK
-   `user_id` UUID FK
-   `title`
-   `body`
-   `type`
-   `read_at`
-   timestamps

## 9.5 Supabase security rules

-   Enable RLS on every user-owned table.
-   A user may select, insert, update, or delete only rows where
    `user_id = auth.uid()`.
-   For profiles, `id = auth.uid()`.
-   Verify account ownership before writing a transaction or transfer.
-   Verify both accounts in a transfer belong to the same authenticated
    user.
-   Use database functions / RPC or a trusted server endpoint for atomic
    transfer operations.
-   Never expose the Supabase service-role key in the Flutter
    application.
-   Do not trust client-submitted `user_id`; derive identity from the
    authenticated session.
-   Validate amount, currency, and account status on the database/server
    side.
-   Do not use demo records as a fallback for a real signed-in user's
    dashboard.

## 9.6 Example balance formulas

For an account: - Opening balance - plus posted income credits - minus
posted expense debits - minus outgoing transfers - plus incoming
transfers

Transfers must be excluded from income and expense totals.

For a selected date range: - Income total = sum of posted income
transactions. - Expense total = sum of posted expense transactions. -
Net cash flow = income total − expense total. - Transfer total should be
reported separately, not included in net income.

------------------------------------------------------------------------

# 10. Cross-Product Security, Privacy, and Operations

## 10.1 Security baseline

-   HTTPS for production.
-   Strong password hashing and secure session management.
-   Role and permission checks on the server.
-   Tenant / user ownership checks on every read and write.
-   Input validation and output encoding.
-   CSRF protection for session-based web forms.
-   Rate limiting for login, password reset, and public endpoints.
-   Secure file upload validation and storage.
-   Secrets stored in environment variables / secret manager.
-   Database backups and tested restore procedures.
-   Audit logs for sensitive actions.
-   Dependency updates and vulnerability review.
-   No hard-coded production credentials.
-   No service-role or admin keys in client apps.

## 10.2 Privacy

-   Collect only information necessary for the product.
-   Give users clear information about what is stored and why.
-   Restrict student and child data especially carefully.
-   Establish retention and deletion rules.
-   Limit staff access to student records by role and assignment.
-   Do not expose personal financial data in Nataye Budget.
-   Separate customer business data in Nataye Tech products.
-   Define export and account-closure workflows.

## 10.3 Backups and recovery

Recommended baseline: - Automated daily database backups. - More
frequent backups for high-transaction systems. - Encrypted off-server
backup copies. - Periodic restore tests. - Document recovery time and
recovery point objectives. - Keep media/file backups aligned with
database backups. - Maintain a migration and rollback strategy for
releases.

## 10.4 Observability

-   Centralized application logs.
-   Error tracking.
-   Health checks.
-   Background job monitoring.
-   Database performance monitoring.
-   Audit trail for business-critical events.
-   Alerting for repeated login failures, payment failures, license
    abuse, and failed jobs.

------------------------------------------------------------------------

# 11. Suggested Delivery Roadmaps

These roadmaps are proposals and should be prioritized after scope
confirmation.

## 11.1 Nataye LMS roadmap

### Phase 1 --- Foundation

-   Laravel project setup.
-   MySQL schema and migrations.
-   Tenant isolation.
-   Authentication and RBAC.
-   School onboarding.
-   School settings and academic year.

### Phase 2 --- School operations

-   Students and guardians.
-   Staff.
-   Grades, sections, subjects.
-   Enrollment.
-   Teacher assignments.
-   Timetables.

### Phase 3 --- Classroom operations

-   Attendance.
-   Course content.
-   Lessons and resources.
-   Online learning access.
-   Announcements.

### Phase 4 --- Assessment

-   Assignments and submissions.
-   Exams and grading.
-   Results.
-   Report cards.

### Phase 5 --- Parent and reporting

-   Parent portal.
-   Notifications.
-   Academic reports.
-   Attendance and progress dashboards.

### Phase 6 --- Extended learning

-   EduTube integration.
-   AI tutor after child-safety and privacy review.
-   Multilingual support.
-   Mobile apps / APIs.

## 11.2 Nataye Tech roadmap

### Phase 1 --- Commercial foundation

-   Organization registration.
-   Product and plan catalog.
-   License creation and validation.
-   Subscription / invoice records.
-   Admin dashboard.

### Phase 2 --- First business product

-   Confirm jewelry store requirements.
-   Build tenant-aware jewelry operations.
-   Connect product entitlement checks.
-   Pilot with one business.

### Phase 3 --- Reliability and billing

-   Payment provider integration.
-   Renewal / expiry notifications.
-   License audit.
-   Customer support workflows.

### Phase 4 --- Supermarket product

-   Confirm supermarket workflows.
-   Build barcode, POS, purchasing, stock, and reporting modules.
-   Reuse licensing platform, not unrelated operational tables.

## 11.3 Nataye Budget roadmap

### Phase 1 --- Personal finance foundation

-   Flutter app structure.
-   Supabase Auth.
-   Profiles and onboarding.
-   Accounts.
-   Income and expenses.
-   Real-user dashboard.

### Phase 2 --- Ledger correctness

-   Transfers.
-   Atomic ledger writes.
-   Balance reconciliation.
-   Transaction history and filters.

### Phase 3 --- Planning and insight

-   Budgets.
-   Monthly analytics.
-   Notifications.
-   Export / backup.

### Phase 4 --- Advanced capabilities

-   Recurring transactions.
-   Multi-currency if required.
-   Optional integrations after security review.

------------------------------------------------------------------------

# 12. Product Decisions Still Needed

The following items are not settled in the available history and should
be decided before production implementation.

## Nataye overall

-   Is Nataye a registered company, product brand, or both?
-   Official brand spelling, logo, colors, typography, and brand
    guidelines.
-   Whether products share a login or remain separate.
-   Hosting and deployment strategy.
-   Supported countries, languages, and currencies.

## Nataye LMS

-   Which national / regional curriculum should be supported first?
-   Exact grade range and grade naming.
-   Academic year and term structure.
-   Grading scale and promotion rules.
-   Admission and transfer policies.
-   Whether school fees / payment collection are in scope.
-   Whether multiple campuses are required at launch.
-   Whether students can use the LMS without internet (offline mode).
-   Whether exams require proctoring.
-   Which notification channels are required.
-   Data retention and parent-consent policies for minors.

## Nataye EduTube

-   Public, school-only, or mixed content.
-   Who can upload content.
-   Whether live streaming is required.
-   Hosting / streaming provider.
-   Content moderation and copyright review workflow.
-   Whether videos can be embedded in third-party LMS courses.

## Nataye Tech

-   Exact first-release jewelry workflows.
-   Exact product list and modules for jewelry.
-   Whether supermarket is a separate app or module.
-   License model: subscription, perpetual, device-based, user-based, or
    hybrid.
-   Pricing, currency, tax, payment gateway, grace period.
-   Online-only or offline-capable license verification.
-   Tenant database strategy and hosting model.

## Nataye Budget

-   Single currency or multi-currency.
-   Whether users can create custom categories.
-   Whether overdrafts are allowed.
-   Whether accounts support opening balances and reconciliation.
-   Whether recurring transactions are needed at launch.
-   Whether bank integration is planned or all entries are manual.
-   Whether shared / family budgets are in scope.
-   Data export and deletion requirements.

------------------------------------------------------------------------

# 13. Recommended Build Standards and Definition of Done

A module should not be considered complete merely because its screens
exist.

A module is ready when: 1. Database migrations are complete and
reproducible. 2. Relationships, indexes, and constraints are
implemented. 3. Authentication and authorization are enforced. 4. Tenant
/ user ownership is verified on every endpoint. 5. Create, read, update,
and delete or archive flows work end-to-end. 6. Validation and error
handling are implemented. 7. Empty, loading, success, and failure states
are designed. 8. Reports use real database data. 9. Audit logging exists
for sensitive operations. 10. Automated tests cover key business rules.
11. Responsive layouts work on supported devices. 12. No demo data is
presented as production data. 13. Backup and restore procedures are
documented for production data. 14. User-facing documentation exists.

------------------------------------------------------------------------

# 14. Suggested Repository Organization

This is a proposal; repositories have not been confirmed.

``` text
nataye/
├── README.md
├── docs/
│   ├── NATAYE_MASTER_BLUEPRINT.md
│   ├── brand/
│   ├── architecture/
│   ├── security/
│   └── decisions/
├── products/
│   ├── nataye-lms/
│   │   ├── docs/
│   │   ├── backend/
│   │   ├── frontend/
│   │   └── database/
│   ├── nataye-edutube/
│   ├── nataye-tech/
│   │   ├── licensing-platform/
│   │   ├── jewelry-management/
│   │   └── supermarket-management/
│   └── nataye-budget/
│       ├── app/
│       ├── supabase/
│       └── docs/
└── shared/
    ├── design-system/
    └── api-contracts/
```

------------------------------------------------------------------------

# 15. Glossary

  -----------------------------------------------------------------------
  Term                                Meaning
  ----------------------------------- -----------------------------------
  Tenant                              An independent school or business
                                      organization using the platform

  Multi-tenancy                       One application serving multiple
                                      organizations with strict data
                                      isolation

  RBAC                                Role-based access control

  LMS                                 Learning Management System

  EduTube                             Nataye educational video platform
                                      concept

  License                             Entitlement allowing an
                                      organization to use a Nataye Tech
                                      product or modules

  Subscription                        Commercial agreement / billing
                                      period associated with product
                                      access

  Ledger entry                        A recorded debit or credit used to
                                      calculate an account balance

  RLS                                 Supabase Row Level Security

  Academic offering                   A subject/class combination taught
                                      to a section in an academic period
  -----------------------------------------------------------------------

------------------------------------------------------------------------

# 16. Final Project Status Snapshot

  -----------------------------------------------------------------------
  Product                 Known status from       Technology
                          discussions             
  ----------------------- ----------------------- -----------------------
  Nataye Smart Education  Vision / concept        Not finalized
  System                                          

  Nataye EduTube          Named component of      Not finalized
                          education vision        

  Nataye LMS              Requirements direction  PHP / Laravel; MySQL
                          established; SRS and    proposed
                          database baseline       
                          requested               

  Nataye Tech             Licensing-platform      Not finalized
                          concept; jewelry first, 
                          supermarket next        

  Nataye Budget           App concept and core    Flutter + Supabase
                          flows discussed         
  -----------------------------------------------------------------------

## Closing note

This master document is a starting source of truth for Nataye planning.
Keep confirmed requirements separate from proposals. When a decision is
approved, record it in a decision log with date, owner, rationale, and
affected modules. Update the database design and SRS whenever a business
rule changes.
