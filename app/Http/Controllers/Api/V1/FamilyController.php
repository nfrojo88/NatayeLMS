<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academics\Agenda;
use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Attendance\Actions\SubmitAbsenceNote;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Fees\Fees;
use App\Domains\Fees\Models\FeeBill;
use App\Domains\Fees\Models\FeePayment;
use App\Domains\Learning\ClassDiary;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\ParentPortal\WeeklySummary;
use App\Domains\People\Models\Student;
use App\Domains\Reporting\StudentProgress;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\WeekTimetable;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Family\AbsenceNoteController;
use App\Http\Controllers\Family\WeekController;
use App\Http\Controllers\Learn\WorkController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The parent's view of their linked children, for the mobile app. Same
 * rules as the web family pages: only verified links, and grades only
 * where the link allows academic access.
 */
class FamilyController extends Controller
{
    public function __construct(private readonly GuardianAccess $access) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($this->access->isParent(), 403, __('Only parents can use this.'));

        return response()->json(['data' => $this->access->links($request->user())->map(fn ($link) => [
            'id' => $link->student_id,
            'name' => $link->student->fullName(),
            'relationship' => $link->relationship,
            'can_view_academic' => (bool) $link->can_view_academic,
        ])->values()]);
    }

    public function agenda(Request $request, Student $student, Agenda $agenda, CurrentSchool $currentSchool): JsonResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);

        return response()->json(StudentController::agendaJson($agenda, $currentSchool->require(), $student, (bool) $link->can_view_academic));
    }

    /**
     * The child's class diary, for guardians with academic access (Decision #92).
     */
    public function diary(Request $request, Student $student, ClassDiary $diary): JsonResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($link->can_view_academic, 403, __('The school has not given you access to coursework for this child.'));

        return response()->json(['data' => $diary->forStudent($student)->map(fn (ClassDiaryEntry $e) => ClassDiary::json($e))->values()]);
    }

    public function absences(Request $request, Student $student): JsonResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        return response()->json(['data' => AbsenceNote::where('student_id', $student->id)
            ->latest('starts_on')->latest('id')->limit(30)->get()
            ->map(fn (AbsenceNote $note) => self::noteJson($note))->values()]);
    }

    public function reportAbsence(Request $request, Student $student, SubmitAbsenceNote $submit): JsonResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);

        $note = $submit->handle($student, $request->user(), AbsenceNoteController::validated($request), $link->guardian_id);

        return response()->json(['data' => self::noteJson($note->refresh())], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private static function noteJson(AbsenceNote $note): array
    {
        return [
            'id' => $note->id,
            'starts_on' => $note->starts_on->toDateString(),
            'ends_on' => $note->ends_on->toDateString(),
            'reason' => $note->reason->value,
            'reason_label' => $note->reason->label(),
            'details' => $note->details,
            'status' => $note->status->value,
            'status_label' => $note->status->label(),
            'reply' => $note->review_note,
        ];
    }

    /**
     * The child's school fees: bills, payments and what is owed (Decision #118).
     */
    /**
     * The child's week (Decision #123): ?start=YYYY-MM-DD, default this week.
     */
    public function week(Request $request, Student $student, WeeklySummary $summary, CurrentSchool $currentSchool): JsonResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);
        $school = $currentSchool->require();
        $w = $summary->build($student, $school, WeekController::start($request, $school->today()), $link->can_view_academic);

        $data = [
            'week_start' => $w['weekStart']->toDateString(),
            'week_end' => $w['weekEnd']->toDateString(),
            'summary' => WeeklySummary::lines($w),
            'attendance' => [
                'days' => $w['attendance']['days'],
                'absent_days' => $w['attendance']['absentDays'],
                'late' => $w['attendance']['late'],
                'excused' => $w['attendance']['excused'],
                'absences' => $w['attendance']['absences']->map(fn ($r) => ['date' => $r->session->attendance_date->toDateString(), 'subject' => $r->session->offering->subject->name])->values(),
            ],
            'notes' => $w['notes']->map(fn ($n) => ['kind' => $n->kind->value, 'date' => $n->noted_on->toDateString(), 'note' => $n->note])->values(),
        ];

        if ($w['academic']) {
            $data += [
                'marks' => $w['marks']->map(fn ($m) => [
                    'subject' => $m->assessment->offering->subject->name, 'title' => $m->assessment->title,
                    'score' => $m->is_absent ? null : (float) $m->score, 'max_score' => (float) $m->assessment->max_score, 'absent' => $m->is_absent,
                ])->values(),
                'homework' => [
                    'due' => $w['homework']['due']->count(),
                    'handed_in' => $w['homework']['handedIn'],
                    'late' => $w['homework']['late'],
                    'missing' => $w['homework']['missing']->map(fn ($a) => ['id' => $a->id, 'subject' => $a->offering->subject->name, 'title' => $a->title])->values(),
                ],
                'lessons_finished' => $w['lessons'],
                'next_tests' => $w['nextTests']->map(fn ($a) => ['subject' => $a->offering->subject->name, 'title' => $a->title, 'scheduled_at' => $a->scheduled_at?->toIso8601String()])->values(),
            ];
        }

        return response()->json(['data' => $data]);
    }

    /**
     * The child's progress report for the term (Decision #122).
     */
    public function progress(Request $request, Student $student, StudentProgress $progress, CurrentSchool $currentSchool): JsonResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($link->can_view_academic, 403);

        $r = $progress->build($student, $currentSchool->require(), $request->integer('term') ?: null);
        if ($r === null) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => [
            'term' => ['id' => $r['term']->id, 'name' => $r['term']->name],
            'terms' => $r['terms']->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values(),
            'pass_mark' => $r['passMark'],
            'overall' => $r['overall'],
            'attendance' => collect($r['attendance'])->except('months')->all() + ['months' => $r['attendance']['months']],
            'homework' => $r['homework'],
            'online' => collect($r['online'])->except('courses')->all(),
            'behaviour' => $r['behaviour'],
            'strengths' => $r['strengths'],
            'to_work_on' => $r['toWorkOn'],
            'advice' => $r['advice'],
            'subjects' => $r['subjects']->map(fn (array $s) => [
                'subject' => $s['subject'],
                'teacher' => $s['teacher'],
                'average' => $s['average'],
                'class_average' => $s['classAverage'],
                'previous' => $s['previous'],
                'change' => $s['change'],
                'status' => $s['status'],
                'homework' => $s['homework'],
                'marks' => $s['marks']->map(fn (array $m) => [
                    'title' => $m['title'], 'type' => $m['type'], 'date' => $m['date']?->toDateString(),
                    'percent' => $m['percent'], 'class_percent' => $m['classPercent'],
                ])->values(),
            ])->values(),
        ]]);
    }

    public function fees(Request $request, Student $student, Fees $fees, CurrentSchool $currentSchool): JsonResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        $account = $fees->account($student);
        $today = $fees->today();

        return response()->json([
            'currency' => 'ETB',
            'due' => $account['due'],
            'paid' => $account['paid'],
            'balance' => $account['balance'],
            'overdue' => $account['overdue'],
            'how_to_pay' => $currentSchool->require()->setting('fees_instructions'),
            'bills' => $account['bills']->map(fn (FeeBill $b) => [
                'id' => $b->id,
                'name' => $b->charge->name,
                'year' => $b->charge->academicYear->name,
                'amount' => $b->amount_birr,
                'discount' => $b->discount_birr,
                'discount_reason' => $b->discount_reason,
                'due' => $b->due(),
                'paid' => $b->paid_birr,
                'due_on' => $b->charge->due_on->toDateString(),
                'status' => $b->paid_birr >= $b->due() ? 'paid' : ($b->charge->due_on->toDateString() < $today ? 'overdue' : ($b->paid_birr > 0 ? 'part_paid' : 'unpaid')),
            ])->values(),
            'payments' => $account['payments']->whereNull('voided_at')->map(fn (FeePayment $p) => [
                'receipt' => $p->receipt(),
                'amount' => $p->amount_birr,
                'method' => $p->method,
                'reference' => $p->reference,
                'paid_on' => $p->paid_on->toDateString(),
                'receipt_url' => route('family.fees.receipt', [$student, $p]),
            ])->values(),
        ]);
    }

    public function timetable(Request $request, Student $student, WeekTimetable $timetable, CurrentSchool $currentSchool): JsonResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        return response()->json(StudentController::timetableJson($timetable, $currentSchool->require(), $timetable->forStudent($student)));
    }

    public function show(Request $request, Student $student): JsonResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);

        $enrollment = $student->enrollments()->where('status', EnrollmentStatus::Active)->with(['section.grade', 'academicYear'])->first();
        $records = AttendanceRecord::where('student_id', $student->id)
            ->whereHas('session', fn (Builder $q) => $q->where('status', '!=', AttendanceSessionStatus::Draft)
                ->when($enrollment, fn (Builder $q) => $q->where('academic_year_id', $enrollment->academic_year_id)));
        $counts = (clone $records)->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');
        $total = (int) $counts->sum();

        $data = [
            'id' => $student->id,
            'name' => $student->fullName(),
            'class' => $enrollment ? trim(($enrollment->section?->grade?->name ?? '').' '.($enrollment->section?->name ?? '')) : null,
            'academic_year' => $enrollment?->academicYear?->name,
            'can_view_academic' => (bool) $link->can_view_academic,
            'attendance' => [
                'counts' => $counts,
                'total' => $total,
                'rate' => $total > 0 ? round((($counts['present'] ?? 0) + ($counts['late'] ?? 0)) / $total * 100, 1) : null,
                'recent' => (clone $records)->whereIn('status', [AttendanceStatus::Absent, AttendanceStatus::Late, AttendanceStatus::Excused])
                    ->with('session.offering.subject')
                    ->get()
                    ->sortByDesc('session.attendance_date')
                    ->take(10)
                    ->map(fn (AttendanceRecord $r) => [
                        'date' => $r->session->attendance_date?->toDateString(),
                        'subject' => $r->session->offering?->subject?->name,
                        'status' => $r->status->value,
                    ])->values(),
            ],
        ];

        if ($link->can_view_academic) {
            $data['assignments'] = WorkController::assignmentsFor($student)
                ->with(['offering.subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)->with('grade')])
                ->latest('due_at')
                ->limit(15)
                ->get()
                ->map(function (Assignment $a) {
                    $latest = $a->submissions->sortByDesc('attempt_number')->first();

                    return [
                        'id' => $a->id,
                        'title' => $a->title,
                        'subject' => $a->offering?->subject?->name,
                        'due_at' => $a->due_at?->toIso8601String(),
                        'submitted' => $latest !== null,
                        'score' => $latest?->grade?->released_at ? $latest->grade->score : null,
                        'max_score' => $a->max_score,
                    ];
                })->values();
            $data += StudentController::academicSummary($student);
        }

        return response()->json(['data' => $data]);
    }
}
