<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Term gradebook per class (teacher calculates drafts) and the school-wide
 * results overview where results are approved and published.
 */
class ResultController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function gradebook(Request $request, ClassOffering $offering): View
    {
        $this->authorize('manageAssessments', $offering);

        $offering->load(['subject', 'section.grade', 'academicYear']);
        $terms = $this->terms($offering);
        $term = $terms->firstWhere('id', $request->integer('term_id')) ?? $this->defaultTerm($terms);

        $assessments = $term === null ? collect() : Assessment::where('class_offering_id', $offering->id)
            ->where('term_id', $term->id)
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        return view('school.results.gradebook', [
            'offering' => $offering,
            'terms' => $terms,
            'term' => $term,
            'assessments' => $assessments,
            'students' => Student::whereIn('id', RecordAttendance::roster($offering))->orderBy('last_name')->orderBy('first_name')->get(),
            'marks' => AssessmentMark::whereIn('assessment_id', $assessments->pluck('id'))->get()->groupBy('student_id')
                ->map(fn (Collection $marks) => $marks->keyBy('assessment_id')),
            'results' => $term === null ? collect() : StudentSubjectResult::where('class_offering_id', $offering->id)
                ->where('term_id', $term->id)->get()->keyBy('student_id'),
        ]);
    }

    public function calculate(Request $request, ClassOffering $offering, CalculateResults $calculate): RedirectResponse
    {
        $this->authorize('manageAssessments', $offering);
        $term = $this->term($request, $offering);

        $summary = $calculate->handle($offering, $term);
        $message = "Results calculated for {$summary['calculated']} ".str('student')->plural($summary['calculated']).'.';
        if ($summary['skipped_assessments'] > 0) {
            $message .= " {$summary['skipped_assessments']} ".str('assessment')->plural($summary['skipped_assessments']).' not yet graded were left out.';
        }

        return back()->with('status', $message);
    }

    public function remarks(Request $request, ClassOffering $offering, ResultWorkflow $workflow): RedirectResponse
    {
        $this->authorize('manageAssessments', $offering);
        $request->validate(['remarks' => ['array'], 'remarks.*' => ['nullable', 'string', 'max:255']]);

        $workflow->updateRemarks($offering, $this->term($request, $offering), (array) $request->input('remarks', []));

        return back()->with('status', __('Remarks saved.'));
    }

    public function transition(Request $request, ClassOffering $offering, ResultWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('results.approve'), 403);

        $data = $request->validate(['action' => ['required', 'in:approve,return,publish']]);
        $term = $this->term($request, $offering);

        $count = match ($data['action']) {
            'approve' => $workflow->approve($offering, $term),
            'return' => $workflow->returnToDraft($offering, $term),
            'publish' => $workflow->publish($offering, $term),
        };

        $message = [
            'approve' => ':count result approved.|:count results approved.',
            'return' => ':count result returned to draft.|:count results returned to draft.',
            'publish' => ':count result published.|:count results published.',
        ][$data['action']];

        return back()->with('status', trans_choice($message, $count));
    }

    /**
     * Every class of the current year with the state of its results.
     */
    public function overview(Request $request): View
    {
        abort_unless($request->user()->can('results.approve'), 403);

        $year = AcademicYear::where('is_current', true)->first();
        $terms = $year === null ? collect() : Term::where('academic_year_id', $year->id)->orderBy('start_date')->get();
        $term = $terms->firstWhere('id', $request->integer('term_id')) ?? $this->defaultTerm($terms);

        $offerings = $year === null || $term === null ? collect() : ClassOffering::where('academic_year_id', $year->id)
            ->where(fn ($q) => $q->whereNull('term_id')->orWhere('term_id', $term->id))
            ->with(['subject', 'section.grade', 'teacher.user'])
            ->get()
            ->sortBy(fn (ClassOffering $o) => [$o->section->grade->sequence ?? 0, $o->section->name, $o->subject->name])
            ->values();

        $states = $term === null ? collect() : StudentSubjectResult::where('term_id', $term->id)
            ->selectRaw('class_offering_id, status, count(*) as total')
            ->groupBy('class_offering_id', 'status')
            ->toBase()
            ->get()
            ->groupBy('class_offering_id');

        $graded = $term === null ? collect() : Assessment::where('term_id', $term->id)
            ->selectRaw('class_offering_id, count(*) as total, sum(status in (\'graded\', \'published\')) as final')
            ->groupBy('class_offering_id')
            ->toBase()
            ->get()
            ->keyBy('class_offering_id');

        return view('school.results.index', [
            'year' => $year,
            'terms' => $terms,
            'term' => $term,
            'offerings' => $offerings,
            'states' => $states,
            'graded' => $graded,
        ]);
    }

    /**
     * @return Collection<int, Term>
     */
    private function terms(ClassOffering $offering): Collection
    {
        return Term::where('academic_year_id', $offering->academic_year_id)
            ->when($offering->term_id, fn ($q) => $q->whereKey($offering->term_id))
            ->orderBy('start_date')
            ->get();
    }

    /**
     * The term running today, else the latest one that started, else the first.
     *
     * @param  Collection<int, Term>  $terms
     */
    private function defaultTerm(Collection $terms): ?Term
    {
        $today = $this->currentSchool->require()->today();

        return $terms->first(fn (Term $t) => $t->start_date <= $today && $t->end_date >= $today)
            ?? $terms->filter(fn (Term $t) => $t->start_date <= $today)->last()
            ?? $terms->first();
    }

    private function term(Request $request, ClassOffering $offering): Term
    {
        $request->validate(['term_id' => ['required', 'integer']]);

        return $this->terms($offering)->firstWhere('id', $request->integer('term_id')) ?? abort(404);
    }

    public static function statusSummary(?Collection $rows): ?ResultStatus
    {
        if ($rows === null || $rows->isEmpty()) {
            return null;
        }

        $statuses = $rows->pluck('status')->unique();

        return $statuses->count() === 1 ? ResultStatus::from($statuses->first()) : ResultStatus::Draft;
    }
}
