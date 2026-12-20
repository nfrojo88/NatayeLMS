<?php

namespace App\Http\Controllers\Family;

use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\ParentPortal\WeeklySummary;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A child's week for the family (Decision #123), any week of the year.
 */
class WeekController extends Controller
{
    public function __invoke(Request $request, Student $student, GuardianAccess $access, CurrentSchool $currentSchool, WeeklySummary $summary): View
    {
        $link = $access->link($request->user(), $student) ?? abort(404);
        $school = $currentSchool->require();
        $start = self::start($request, $school->today());

        return view('family.week', [
            'student' => $student,
            'school' => $school,
            'week' => $summary->build($student, $school, $start, $link->can_view_academic),
            'previous' => $start->subWeek(),
            'next' => $start->addWeek()->lte($school->today()) ? $start->addWeek() : null,
        ]);
    }

    /**
     * The Monday of the asked week (default this week), never in the future.
     */
    public static function start(Request $request, CarbonImmutable $today): CarbonImmutable
    {
        $asked = $request->query('start');
        $day = is_string($asked) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked) && checkdate((int) substr($asked, 5, 2), (int) substr($asked, 8, 2), (int) substr($asked, 0, 4))
            ? CarbonImmutable::createFromFormat('!Y-m-d', $asked)
            : $today;

        return WeeklySummary::weekStart($day->gt($today) ? $today : $day);
    }
}
