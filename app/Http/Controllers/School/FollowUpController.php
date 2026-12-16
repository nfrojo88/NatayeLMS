<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Communication\MessagingAccess;
use App\Domains\People\Models\Student;
use App\Domains\Reporting\FollowUp;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public const REASONS = ['absent', 'rate', 'late', 'work'];

    public function __invoke(Request $request, FollowUp $followUp, CurrentSchool $currentSchool, MessagingAccess $messaging): View
    {
        abort_unless($followUp->available(), 403);

        $reason = in_array($request->query('reason'), self::REASONS, true) ? $request->query('reason') : null;
        $all = $followUp->run();
        $rows = $all->when($reason, fn ($rows) => $rows->filter(fn (array $row) => in_array($reason, $row['reasons'], true))->values());
        $limit = (int) config('followup.limit');

        $students = Student::with('activeEnrollment.section.grade')
            ->whereIn('id', $rows->take($limit)->pluck('student_id'))
            ->get()
            ->keyBy('id');

        $membership = $currentSchool->membership();
        $year = AcademicYear::where('is_current', true)->first();

        return view('school.follow-up', [
            'rows' => $rows->take($limit),
            'total' => $rows->count(),
            'counts' => collect(self::REASONS)->mapWithKeys(fn ($r) => [$r => $all->filter(fn ($row) => in_array($r, $row['reasons'], true))->count()]),
            'reason' => $reason,
            'students' => $students,
            'scope' => $followUp->scope(),
            'window' => $followUp->window($year),
            'canOpen' => $membership->hasPermission('students.view'),
            // Teachers see only students they teach, whose parents they may message.
            'canMessage' => $messaging->canUse() && $messaging->isStaffSender()
                && ($membership->hasPermission('students.view') || ! in_array('all', $followUp->scope(), true)),
        ]);
    }
}
