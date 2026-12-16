<?php

/*
| When a student is put on the "Students to follow up" list (Decision #89).
| All counts look back over the last `days` days of the current academic
| year, using submitted registers only (drafts are not counted).
*/

return [

    // How far back to look.
    'days' => (int) env('FOLLOWUP_DAYS', 30),

    // Days with at least one "absent" mark.
    'absent_days' => (int) env('FOLLOWUP_ABSENT_DAYS', 3),

    // Attendance rate below this percentage: (present + late) / (present + late + absent).
    // Excused marks are left out. Only once there are at least `min_marks` marks.
    'rate_below' => (int) env('FOLLOWUP_RATE_BELOW', 85),
    'min_marks' => (int) env('FOLLOWUP_MIN_MARKS', 10),

    // Times marked late.
    'late' => (int) env('FOLLOWUP_LATE', 5),

    // Published assignments that were due and not handed in.
    'missing_work' => (int) env('FOLLOWUP_MISSING_WORK', 2),

    // The longest list shown on one page.
    'limit' => 200,

];
