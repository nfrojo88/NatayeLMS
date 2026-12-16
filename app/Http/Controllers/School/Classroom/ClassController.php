<?php

namespace App\Http\Controllers\School\Classroom;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\LiveLesson;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "My classes": a teacher's assigned class offerings, or every class for
 * staff with school-wide attendance or course permissions.
 */
class ClassController extends Controller
{
    public const PERMISSIONS = ['attendance.record', 'attendance.view_all', 'courses.manage', 'courses.manage_all', 'announcements.class', 'assignments.manage', 'assessments.manage', 'results.approve'];

    public function index(CurrentSchool $currentSchool): View
    {
        abort_unless(Gate::any(self::PERMISSIONS), 403);

        $year = AcademicYear::where('is_current', true)->first();
        $seeAll = Gate::any(['attendance.view_all', 'courses.manage_all', 'results.approve']);
        $today = $currentSchool->require()->today();

        $offerings = $year === null ? collect() : ClassOffering::where('academic_year_id', $year->id)
            ->when(! $seeAll, fn (Builder $q) => $q->where('teacher_membership_id', $currentSchool->membership()->id))
            ->with(['subject', 'section.grade', 'teacher.user', 'courseSection.course'])
            ->get()
            ->sortBy(fn (ClassOffering $o) => [$o->section->grade->sequence ?? 0, $o->section->name, $o->subject->name])
            ->values();

        $todaySessions = AttendanceSession::whereIn('class_offering_id', $offerings->pluck('id'))
            ->whereDate('attendance_date', $today)
            ->get()
            ->keyBy('class_offering_id');

        return view('school.classes.index', [
            'year' => $year,
            'offerings' => $offerings,
            'todaySessions' => $todaySessions,
            'seeAll' => $seeAll,
            'today' => $today,
        ]);
    }

    public function show(ClassOffering $offering, CurrentSchool $currentSchool): View
    {
        $this->authorize('view', $offering);

        $offering->load(['subject', 'section.grade', 'academicYear', 'teacher.user', 'courseSection.course']);

        return view('school.classes.show', [
            'offering' => $offering,
            'today' => $currentSchool->require()->today(),
            'rosterCount' => RecordAttendance::roster($offering)->count(),
            'sessions' => AttendanceSession::where('class_offering_id', $offering->id)
                ->withCount(['records as absent_count' => fn (Builder $q) => $q->where('status', 'absent')])
                ->latest('attendance_date')
                ->limit(10)
                ->get(),
            'sharedCourses' => Course::where('subject_id', $offering->subject_id)
                ->where('grade_id', $offering->grade_id)
                ->orderBy('title')
                ->get(),
            'announcements' => Announcement::live()
                ->whereHas('targets', fn (Builder $q) => $q
                    ->where('target_type', Announcement::TARGET_CLASS_OFFERING)
                    ->where('target_id', $offering->id))
                ->latest('published_at')
                ->limit(5)
                ->get(),
            'assignments' => Gate::allows('manageAssignments', $offering)
                ? Assignment::where('class_offering_id', $offering->id)->withCount('submissions')->latest()->limit(10)->get()
                : collect(),
            'liveLessons' => Gate::allows('teach', $offering)
                ? LiveLesson::where('class_offering_id', $offering->id)->where('ends_at', '>', now()->subDays(7))->orderBy('starts_at')->limit(20)->get()
                : collect(),
            'diary' => ClassDiaryEntry::where('class_offering_id', $offering->id)->orderByDesc('entry_date')->limit(3)->get(),
            'assessments' => Gate::allows('manageAssessments', $offering)
                ? Assessment::where('class_offering_id', $offering->id)->with('term')->latest()->limit(10)->get()
                : collect(),
        ]);
    }
}
