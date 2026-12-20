<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Assessments\Actions\TakeQuiz;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assignments\Actions\SubmitAssignment;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentGrade;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Learn\Concerns\ResolvesStudent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The student's assignments, online quizzes and results.
 */
class WorkController extends Controller
{
    use ResolvesStudent;

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function assignments(): View
    {
        $student = $this->currentStudent($this->currentSchool);

        $assignments = self::assignmentsFor($student)
            ->with(['offering.subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)->with('grade')])
            ->orderByRaw('due_at is null, due_at')
            ->get();

        return view('learn.assignments.index', [
            'assignments' => $assignments,
            'quizzes' => self::quizzesFor($student)->with('offering.subject')->orderBy('scheduled_at')->get(),
            'attempts' => AssessmentAttempt::where('student_id', $student->id)->get()->keyBy('assessment_id'),
            'school' => $this->currentSchool->require(),
        ]);
    }

    public function assignment(Assignment $assignment): View
    {
        $student = $this->currentStudent($this->currentSchool);
        $this->ensureAssignment($assignment, $student);

        $submissions = $assignment->submissions()->where('student_id', $student->id)
            ->with(['files', 'grade'])->orderByDesc('attempt_number')->get();

        return view('learn.assignments.show', [
            'assignment' => $assignment->load('offering.subject'),
            'submissions' => $submissions,
            'canSubmit' => $assignment->isAvailable()
                && $submissions->count() < $assignment->max_attempts
                && ($assignment->allow_late || ! $assignment->isPastDue()),
            'school' => $this->currentSchool->require(),
        ]);
    }

    public function submit(Request $request, Assignment $assignment, SubmitAssignment $submit): RedirectResponse
    {
        $student = $this->currentStudent($this->currentSchool);
        $this->ensureAssignment($assignment, $student);

        $request->validate([
            'text_response' => ['nullable', 'string', 'max:50000'],
            'files' => ['nullable', 'array', 'max:'.SubmitAssignment::MAX_FILES],
            'files.*' => ['file', 'max:'.SubmitAssignment::MAX_KILOBYTES, 'extensions:'.implode(',', SubmitAssignment::EXTENSIONS)],
        ]);

        $submission = $submit->handle($assignment, $student, $request->input('text_response'), $request->file('files', []));

        return back()->with('status', $submission->is_late ? __('Submitted (late).') : __('Submitted. Your teacher will grade it.'));
    }

    public function quiz(Assessment $assessment, TakeQuiz $quiz): View
    {
        $student = $this->currentStudent($this->currentSchool);
        $this->ensureQuiz($assessment, $student);

        $assessment->load(['offering.subject', 'questions']);
        $attempt = AssessmentAttempt::where('assessment_id', $assessment->id)->where('student_id', $student->id)->first();
        if ($attempt !== null) {
            $attempt->setRelation('assessment', $assessment);
            $quiz->expireIfOverdue($attempt);
        }
        $released = $assessment->status === AssessmentStatus::Published;

        return view('learn.quizzes.show', [
            'assessment' => $assessment,
            'attempt' => $attempt,
            'questions' => TakeQuiz::questionsFor($assessment, $attempt),
            'answers' => $attempt?->answers()->get()->keyBy('question_id') ?? collect(),
            'released' => $released,
            'mark' => $released ? AssessmentMark::where('assessment_id', $assessment->id)->where('student_id', $student->id)->first() : null,
            'school' => $this->currentSchool->require(),
        ]);
    }

    public function startQuiz(Assessment $assessment, TakeQuiz $quiz): RedirectResponse
    {
        $student = $this->currentStudent($this->currentSchool);
        $this->ensureQuiz($assessment, $student);
        $quiz->start($assessment, $student);

        return redirect()->route('learn.quizzes.show', $assessment);
    }

    /**
     * Answers saved as the student goes (every change, from the page's script).
     */
    public function saveQuiz(Request $request, Assessment $assessment, TakeQuiz $quiz): JsonResponse
    {
        $student = $this->currentStudent($this->currentSchool);
        $this->ensureQuiz($assessment, $student);
        $attempt = $this->openAttempt($assessment, $student);
        $request->validate(['answers' => ['nullable', 'array', 'max:500']]);

        if ($quiz->expireIfOverdue($attempt)) {
            return response()->json(['message' => __('Your time is up. Your saved answers were submitted.'), 'expired' => true], 409);
        }

        $quiz->save($attempt, (array) $request->input('answers', []));
        $school = $this->currentSchool->require();

        return response()->json(['saved_at' => $school->local($attempt->saved_at, 'H:i')]);
    }

    public function submitQuiz(Request $request, Assessment $assessment, TakeQuiz $quiz): RedirectResponse
    {
        $student = $this->currentStudent($this->currentSchool);
        $this->ensureQuiz($assessment, $student);
        $attempt = $this->openAttempt($assessment, $student);

        $request->validate(['answers' => ['nullable', 'array', 'max:500']]);

        if ($quiz->expireIfOverdue($attempt)) {
            return redirect()->route('learn.quizzes.show', $assessment)->with('status', __('Your time is up. Your saved answers were submitted.'));
        }

        $quiz->submit($attempt, (array) $request->input('answers', []));

        return redirect()->route('learn.quizzes.show', $assessment)->with('status', __('Quiz submitted.'));
    }

    private function openAttempt(Assessment $assessment, Student $student): AssessmentAttempt
    {
        $attempt = AssessmentAttempt::where('assessment_id', $assessment->id)->where('student_id', $student->id)
            ->where('status', AttemptStatus::InProgress)->firstOrFail();

        return $attempt->setRelation('assessment', $assessment->load('questions'));
    }

    public function results(): View
    {
        $student = $this->currentStudent($this->currentSchool);

        $results = StudentSubjectResult::where('student_id', $student->id)
            ->where('status', ResultStatus::Published)
            ->with(['offering.subject', 'term'])
            ->get()
            ->sortBy([['term.start_date', 'desc'], ['offering.subject.name', 'asc']])
            ->groupBy('term_id');

        $marks = AssessmentMark::where('student_id', $student->id)
            ->whereHas('assessment', fn (Builder $q) => $q->where('status', AssessmentStatus::Published))
            ->with('assessment.offering.subject')
            ->get()
            ->sortByDesc('assessment.scheduled_at');

        $grades = AssignmentGrade::whereNotNull('released_at')
            ->whereHas('submission', fn (Builder $q) => $q->where('student_id', $student->id))
            ->with('submission.assignment.offering.subject')
            ->latest('released_at')
            ->get();

        return view('learn.results', [
            'results' => $results,
            'marks' => $marks,
            'grades' => $grades,
            'reportCards' => ReportCard::where('student_id', $student->id)
                ->where('status', ReportCardStatus::Published)
                ->with('term')
                ->latest('published_at')
                ->get(),
        ]);
    }

    /**
     * Published or closed assignments set for the student, already available.
     *
     * @return Builder<Assignment>
     */
    public static function assignmentsFor(Student $student): Builder
    {
        return Assignment::whereIn('status', [AssignmentStatus::Published, AssignmentStatus::Closed])
            ->where(fn (Builder $q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()))
            ->whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', self::sectionIds($student)))
            ->where(fn (Builder $q) => $q
                ->whereDoesntHave('targets')
                ->orWhereHas('targets', fn (Builder $t) => $t->where('student_id', $student->id)));
    }

    /**
     * Online quizzes of the student's classes that have been scheduled.
     *
     * @return Builder<Assessment>
     */
    public static function quizzesFor(Student $student): Builder
    {
        return Assessment::where('delivery', 'online')
            ->where('status', '!=', AssessmentStatus::Draft)
            ->whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', self::sectionIds($student)));
    }

    /**
     * @return Collection<int, int>
     */
    private static function sectionIds(Student $student): Collection
    {
        return Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->pluck('section_id');
    }

    private function ensureAssignment(Assignment $assignment, Student $student): void
    {
        abort_unless(self::assignmentsFor($student)->whereKey($assignment->id)->exists(), 404);
    }

    private function ensureQuiz(Assessment $assessment, Student $student): void
    {
        abort_unless(self::quizzesFor($student)->whereKey($assessment->id)->exists(), 404);
    }
}
