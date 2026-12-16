<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Communication\MessagingAccess;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Reporting\FollowUp;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * A homeroom teacher's section at a glance (Decision #93): every student,
 * today's marks and the last 30 days across all of the section's classes.
 */
class HomeroomController extends Controller
{
    public function __invoke(CurrentSchool $currentSchool, FollowUp $followUp, MessagingAccess $messaging): View
    {
        $membership = $currentSchool->membership();
        $school = $currentSchool->require();
        $year = AcademicYear::where('is_current', true)->first();

        $sections = $year === null ? collect() : Section::where('homeroom_membership_id', $membership->id)
            ->where('academic_year_id', $year->id)
            ->with(['grade', 'activeEnrollments.student'])
            ->get()
            ->sortBy(fn (Section $s) => [$s->grade->sequence ?? 0, $s->name]);
        abort_if($sections->isEmpty(), 403, __('You are not the homeroom teacher of a section this year.'));

        $today = $school->today()->toDateString();
        $views = $sections->map(function (Section $section) use ($followUp, $today) {
            $students = $section->activeEnrollments->pluck('student')->filter()->sortBy(fn ($s) => [$s->first_name, $s->last_name])->values();
            $offeringIds = ClassOffering::where('section_id', $section->id)->pluck('id');

            $todayMarks = AttendanceRecord::whereIn('student_id', $students->pluck('id'))
                ->whereHas('session', fn ($q) => $q->whereIn('class_offering_id', $offeringIds)
                    ->whereDate('attendance_date', $today)
                    ->where('status', '!=', AttendanceSessionStatus::Draft))
                ->get(['student_id', 'status'])
                ->groupBy('student_id')
                ->map(fn ($marks) => $marks->countBy(fn ($m) => $m->status->value));

            return [
                'section' => $section,
                'students' => $students,
                'figures' => $followUp->forStudents($students->pluck('id'), $offeringIds),
                'today' => $todayMarks,
                'guardians' => StudentGuardian::whereIn('student_id', $students->pluck('id'))->whereNotNull('verified_at')
                    ->selectRaw('student_id, count(*) as total')->groupBy('student_id')->toBase()->pluck('total', 'student_id'),
            ];
        });

        return view('school.homeroom', [
            'views' => $views,
            'window' => $followUp->window($year),
            'canMessage' => $messaging->canUse() && $messaging->isStaffSender(),
        ]);
    }
}
