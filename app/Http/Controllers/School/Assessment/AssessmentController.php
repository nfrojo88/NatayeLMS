<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Actions\ChangeAssessmentStatus;
use App\Domains\Assessments\Actions\CorrectMark;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Actions\SaveQuestion;
use App\Domains\Assessments\Actions\TakeQuiz;
use App\Domains\Assessments\Enums\AssessmentDelivery;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\AssessmentType;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAnswer;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Domains\Assessments\TestSchedule;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Grading\Actions\ResultsLock;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Teacher side of tests, exams and online quizzes: set up, questions,
 * mark entry, marking of written answers and the status workflow.
 */
class AssessmentController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function create(Request $request, ClassOffering $offering): View
    {
        $this->authorize('manageAssessments', $offering);

        return $this->form($offering, new Assessment([
            'term_id' => $request->integer('term_id') ?: $offering->term_id,
            'weight' => 10,
            'assessment_type' => AssessmentType::Test,
        ]));
    }

    public function store(Request $request, ClassOffering $offering, SaveAssessment $save): RedirectResponse
    {
        $this->authorize('manageAssessments', $offering);

        $assessment = $save->handle($offering, $this->validated($request));

        return redirect()->route('school.assessments.show', $assessment)
            ->with('status', $assessment->isOnline() ? 'Quiz created. Add its questions, then schedule it.' : 'Assessment created.');
    }

    public function edit(Assessment $assessment): View
    {
        $this->authorize('manageAssessments', $assessment->offering);

        return $this->form($assessment->offering, $assessment);
    }

    public function update(Request $request, Assessment $assessment, SaveAssessment $save): RedirectResponse
    {
        $this->authorize('manageAssessments', $assessment->offering);

        $save->handle($assessment->offering, $this->validated($request), $assessment);

        return redirect()->route('school.assessments.show', $assessment)->with('status', __('Assessment updated.'));
    }

    public function show(Assessment $assessment, TakeQuiz $quiz): View
    {
        $offering = $assessment->offering;
        $this->authorize('manageAssessments', $offering);

        // Attempts whose time ran out are submitted with their saved answers (Decision #121).
        if ($assessment->isOnline()) {
            $assessment->attempts()->where('status', AttemptStatus::InProgress)->get()
                ->each(fn (AssessmentAttempt $attempt) => $quiz->expireIfOverdue($attempt->setRelation('assessment', $assessment)));
        }

        $offering->load(['subject', 'section.grade']);
        $students = Student::whereIn('id', RecordAttendance::roster($offering))->orderBy('last_name')->orderBy('first_name')->get();

        $toMark = $assessment->isOnline()
            ? AssessmentAnswer::whereNull('score_awarded')
                ->whereHas('attempt', fn ($q) => $q->where('assessment_id', $assessment->id)->where('status', '!=', AttemptStatus::InProgress))
                ->with(['question', 'attempt.student'])
                ->get()
            : collect();

        // How the class did on each question: answers with full marks out of those marked.
        $questionStats = $assessment->isOnline()
            ? AssessmentAnswer::whereNotNull('score_awarded')
                ->whereHas('attempt', fn ($q) => $q->where('assessment_id', $assessment->id)->where('status', '!=', AttemptStatus::InProgress))
                ->with('question')
                ->get()
                ->groupBy('question_id')
                ->map(fn ($answers) => [
                    'marked' => $answers->count(),
                    'full' => $answers->filter(fn (AssessmentAnswer $a) => (float) $a->score_awarded >= (float) $a->question->points)->count(),
                ])
            : collect();

        return view('school.assessments.show', [
            'assessment' => $assessment->load(['term', 'questions']),
            'offering' => $offering,
            'students' => $students,
            'marks' => $assessment->marks()->get()->keyBy('student_id'),
            'attempts' => $assessment->attempts()->get()->keyBy('student_id'),
            'toMark' => $toMark,
            'questionStats' => $questionStats,
            'locked' => ResultsLock::isLocked($offering->id, $assessment->term_id),
            'next' => collect(ChangeAssessmentStatus::NEXT[$assessment->status->value])->map(fn ($s) => AssessmentStatus::from($s)),
            'school' => $this->currentSchool->require(),
            'sameDay' => app(TestSchedule::class)->sameDay($assessment, $this->currentSchool->require()),
        ]);
    }

    public function storeQuestion(Request $request, Assessment $assessment, SaveQuestion $save): RedirectResponse
    {
        $this->authorize('manageAssessments', $assessment->offering);
        $save->handle($assessment, $this->validatedQuestion($request));

        return back()->with('status', __('Question added.'));
    }

    public function destroyQuestion(Assessment $assessment, AssessmentQuestion $question, SaveQuestion $save): RedirectResponse
    {
        $this->authorize('manageAssessments', $assessment->offering);
        abort_unless($question->assessment_id === $assessment->id, 404);
        $save->delete($assessment, $question);

        return back()->with('status', __('Question removed.'));
    }

    public function marks(Request $request, Assessment $assessment, RecordMarks $record): RedirectResponse
    {
        $this->authorize('manageAssessments', $assessment->offering);

        $request->validate(['marks' => ['required', 'array']]);
        $count = $record->handle($assessment, (array) $request->input('marks'));

        return back()->with('status', trans_choice('Marks saved for :count student.|Marks saved for :count students.', $count));
    }

    public function status(Request $request, Assessment $assessment, ChangeAssessmentStatus $change): RedirectResponse
    {
        $this->authorize('manageAssessments', $assessment->offering);

        $data = $request->validate(['status' => ['required', Rule::enum(AssessmentStatus::class)]]);
        $target = AssessmentStatus::from($data['status']);

        $change->handle($assessment, $target);

        return back()->with('status', __('The assessment is now :target.', ['target' => $target->label()]));
    }

    public function markAnswer(Request $request, AssessmentAnswer $answer, TakeQuiz $quiz): RedirectResponse
    {
        $this->authorize('manageAssessments', $answer->attempt->assessment->offering);

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $quiz->mark($answer, (float) $data['score'], $data['feedback'] ?? null);

        return back()->with('status', __('Answer marked.'));
    }

    public function correct(Request $request, Assessment $assessment, CorrectMark $correct): RedirectResponse
    {
        abort_unless($request->user()->can('results.approve'), 403);

        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'score' => ['nullable', 'numeric', 'min:0'],
            'absent' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $correct->handle($assessment, $student, isset($data['score']) ? (float) $data['score'] : null, $request->boolean('absent'), $data['reason']);

        return back()->with('status', __('Mark corrected and results recalculated.'));
    }

    private function form(ClassOffering $offering, Assessment $assessment): View
    {
        $offering->load(['subject', 'section.grade']);

        return view('school.assessments.form', [
            'offering' => $offering,
            'assessment' => $assessment,
            'school' => $this->currentSchool->require(),
            'terms' => Term::where('academic_year_id', $offering->academic_year_id)
                ->when($offering->term_id, fn ($q) => $q->whereKey($offering->term_id))
                ->orderBy('start_date')
                ->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'term_id' => ['required', 'integer', Rule::exists('terms', 'id')->where('school_id', $this->currentSchool->id())],
            'assessment_type' => ['required', Rule::enum(AssessmentType::class)],
            'delivery' => ['required', Rule::enum(AssessmentDelivery::class)],
            'max_score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'scheduled_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'reveal_answers' => ['nullable', 'boolean'],
        ]);

        $data['time_limit_minutes'] = $data['delivery'] === AssessmentDelivery::Online->value ? ($data['time_limit_minutes'] ?? null) : null;
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['reveal_answers'] = $request->boolean('reveal_answers');

        $school = $this->currentSchool->require();
        $data['scheduled_at'] = $school->parseLocal($data['scheduled_at'] ?? null);
        $data['closes_at'] = $school->parseLocal($data['closes_at'] ?? null);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedQuestion(Request $request): array
    {
        return $request->validate([
            'question_type' => ['required', Rule::enum(QuestionType::class)],
            'question_text' => ['required', 'string', 'max:5000'],
            'points' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'options' => ['nullable', 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct' => ['nullable', 'string', 'max:10'],
            'accepted' => ['nullable', 'string', 'max:1000'],
            'explanation' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
