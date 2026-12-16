<?php

/*
| How long Nataye keeps records before `php artisan nataye:retention --apply`
| removes them. These follow the draft policy in docs/PILOT_READINESS.md §1;
| change them only when the school's signed-off policy says otherwise.
|
| Periods count back from today. "Current year + N years" in the policy is
| written here as N + 1 years, so a record is never removed in the year it
| belongs to or the N years after it.
*/

return [

    // In-app notifications, and records of who opened an announcement: 12 months.
    'notifications_months' => (int) env('RETAIN_NOTIFICATIONS_MONTHS', 12),

    // Audit log: 7 years.
    'audit_log_years' => (int) env('RETAIN_AUDIT_LOG_YEARS', 7),

    // Attendance registers and their records: current year + 5 years.
    'attendance_years' => (int) env('RETAIN_ATTENDANCE_YEARS', 6),

    // Assignment uploads and written answers: current year + 1 year.
    // The submission row, its late flag and its grade stay.
    'submission_content_years' => (int) env('RETAIN_SUBMISSION_CONTENT_YEARS', 2),

    // Quiz and test answers: current year + 1 year. The attempt and its mark stay.
    'quiz_answer_years' => (int) env('RETAIN_QUIZ_ANSWER_YEARS', 2),

];
