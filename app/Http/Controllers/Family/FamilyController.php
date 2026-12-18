<?php

namespace App\Http\Controllers\Family;

use App\Domains\Academics\Agenda;
use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\TestSchedule;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Communication\Actions\AnnouncementAudienceResolver;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Learn\LearnController;
use App\Http\Controllers\Learn\WorkController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Parent portal: a parent's verified children and, per child, what the
 * school allows them to see.
 */
class FamilyController extends Controller
{
    public function __construct(
        private readonly GuardianAccess $access,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        abort_unless($this->access->isParent(), 403);

        $links = $this->access->links($request->user());

        if ($links->count() === 1) {
            return redirect()->route('family.show', $links->first()->student_id);
        }

        return view('family.index', ['links' => $links]);
    }

    public function show(Request $request, Student $student, AnnouncementAudienceResolver $audience, Agenda $agenda): View
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);
        $academic = $link->can_view_academic;

        $enrollment = $student->enrollments()->where('status', EnrollmentStatus::Active)->with(['section.grade', 'section.homeroomTeacher.user', 'academicYear'])->first();
        $records = AttendanceRecord::where('student_id', $student->id)
            ->whereHas('session', fn (Builder $q) => $q->where('status', '!=', AttendanceSessionStatus::Draft)
                ->when($enrollment, fn (Builder $q) => $q->where('academic_year_id', $enrollment->academic_year_id)));

        $counts = (clone $records)->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');
        $total = (int) $counts->sum();

        $data = [
            'student' => $student,
            'link' => $link,
            'children' => $this->access->links($request->user()),
            'enrollment' => $enrollment,
            'attendance' => [
                'counts' => $counts,
                'total' => $total,
                'rate' => $total > 0 ? round((($counts['present'] ?? 0) + ($counts['late'] ?? 0)) / $total * 100, 1) : null,
                'recent' => (clone $records)->whereIn('status', [AttendanceStatus::Absent, AttendanceStatus::Late, AttendanceStatus::Excused])
                    ->with('session.offering.subject')
                    ->get()
                    ->sortByDesc('session.attendance_date')
                    ->take(10),
            ],
            'announcements' => $audience->visibleTo(Announcement::live(), $this->currentSchool->membership())->latest('published_at')->limit(5)->get(),
            'school' => $this->currentSchool->require(),
            'today' => $agenda->studentToday($this->currentSchool->require(), $student),
            'due' => $academic ? $agenda->studentDue($student) : null,
            'live' => $agenda->studentLive($student),
            'tests' => $academic ? app(TestSchedule::class)->forStudent($student, $this->currentSchool->require()) : null,
        ];

        if ($academic) {
            $data += [
                'assignments' => WorkController::assignmentsFor($student)
                    ->with(['offering.subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)->with('grade')])
                    ->latest('due_at')
                    ->limit(15)
                    ->get(),
                'results' => StudentSubjectResult::where('student_id', $student->id)
                    ->where('status', ResultStatus::Published)
                    ->with(['offering.subject', 'term'])
                    ->get()
                    ->sortBy([['term.start_date', 'desc'], ['offering.subject.name', 'asc']])
                    ->groupBy('term_id'),
                'marks' => AssessmentMark::where('student_id', $student->id)
                    ->whereHas('assessment', fn (Builder $q) => $q->where('status', AssessmentStatus::Published))
                    ->with('assessment.offering.subject')
                    ->get()
                    ->sortByDesc('assessment.scheduled_at')
                    ->take(15),
                // Online lesson progress per course (Decision #91).
                'courses' => LearnController::coursesWithProgress($student),
                'reportCards' => ReportCard::where('student_id', $student->id)
                    ->where('status', ReportCardStatus::Published)
                    ->with('term')
                    ->latest('published_at')
                    ->get(),
            ];
        }

        return view('family.show', $data);
    }
}
