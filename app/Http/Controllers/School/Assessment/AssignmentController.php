<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Assignments\Actions\GradeSubmission;
use App\Domains\Assignments\Actions\PublishAssignment;
use App\Domains\Assignments\Actions\SaveAssignment;
use App\Domains\Assignments\Enums\SubmissionType;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Assignments\Models\SubmissionFile;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Teacher side of assignments: create, publish, grade and release.
 */
class AssignmentController extends Controller
{
    public const LINK_MINUTES = 30;

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public static function fileUrl(SubmissionFile $file): string
    {
        return URL::temporarySignedRoute('school.submission-files.download', now()->addMinutes(self::LINK_MINUTES), ['file' => $file->id]);
    }

    public function create(ClassOffering $offering): View
    {
        $this->authorize('manageAssignments', $offering);

        return $this->form($offering, new Assignment(['max_score' => 10]));
    }

    public function store(Request $request, ClassOffering $offering, SaveAssignment $save): RedirectResponse
    {
        $this->authorize('manageAssignments', $offering);

        $assignment = $save->handle($offering, $this->validated($request), $this->studentIds($request));

        return redirect()->route('school.assignments.show', $assignment)->with('status', __('Assignment saved as a draft.'));
    }

    public function edit(Assignment $assignment): View
    {
        $this->authorize('manageAssignments', $assignment->offering);

        return $this->form($assignment->offering, $assignment);
    }

    public function update(Request $request, Assignment $assignment, SaveAssignment $save): RedirectResponse
    {
        $this->authorize('manageAssignments', $assignment->offering);

        $save->handle($assignment->offering, $this->validated($request), $this->studentIds($request), $assignment);

        return redirect()->route('school.assignments.show', $assignment)->with('status', __('Assignment updated.'));
    }

    public function show(Assignment $assignment): View
    {
        $offering = $assignment->offering;
        $this->authorize('manageAssignments', $offering);

        $offering->load(['subject', 'section.grade']);
        $students = Student::whereIn('id', $assignment->studentIds())->orderBy('last_name')->orderBy('first_name')->get();
        $submissions = $assignment->submissions()->with(['files', 'grade'])->orderByDesc('attempt_number')->get()->groupBy('student_id');

        return view('school.assignments.show', [
            'assignment' => $assignment,
            'offering' => $offering,
            'students' => $students,
            'submissions' => $submissions,
            'targeted' => $assignment->targets()->exists(),
        ]);
    }

    public function publish(Assignment $assignment, PublishAssignment $publish): RedirectResponse
    {
        $this->authorize('manageAssignments', $assignment->offering);
        $publish->handle($assignment);

        return back()->with('status', __('Assignment published. Students have been notified.'));
    }

    public function close(Assignment $assignment, PublishAssignment $publish): RedirectResponse
    {
        $this->authorize('manageAssignments', $assignment->offering);
        $publish->close($assignment);

        return back()->with('status', __('Assignment closed to new submissions.'));
    }

    public function release(Assignment $assignment, GradeSubmission $grade): RedirectResponse
    {
        $this->authorize('manageAssignments', $assignment->offering);
        $count = $grade->releaseAll($assignment);

        return back()->with('status', trans_choice(':count grade released to students.|:count grades released to students.', $count));
    }

    public function grade(Request $request, AssignmentSubmission $submission, GradeSubmission $grade): RedirectResponse
    {
        $this->authorize('manageAssignments', $submission->assignment->offering);

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'release' => ['nullable', 'boolean'],
        ]);

        $grade->handle($submission, (float) $data['score'], $data['feedback'] ?? null, $request->boolean('release'));

        return back()->with('status', __('Grade saved.'));
    }

    public function download(Request $request, SubmissionFile $file): StreamedResponse
    {
        $submission = $file->submission;
        $student = Student::where('user_id', $request->user()->id)->first();

        abort_unless(
            Gate::allows('manageAssignments', $submission->assignment->offering) || ($student !== null && $student->id === $submission->student_id),
            403,
        );

        return Storage::disk(SubmissionFile::DISK)->download($file->storage_key, $file->original_filename);
    }

    private function form(ClassOffering $offering, Assignment $assignment): View
    {
        $offering->load(['subject', 'section.grade']);

        return view('school.assignments.form', [
            'offering' => $offering,
            'assignment' => $assignment,
            'school' => $this->currentSchool->require(),
            'roster' => Student::whereIn('id', RecordAttendance::roster($offering))->orderBy('last_name')->orderBy('first_name')->get(),
            'selected' => $assignment->exists ? $assignment->targets()->pluck('student_id')->all() : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'available_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'submission_type' => ['required', Rule::enum(SubmissionType::class)],
            'allow_late' => ['nullable', 'boolean'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
        ]);

        $school = $this->currentSchool->require();

        return [
            'title' => $data['title'],
            'instructions' => $data['instructions'] ?? null,
            'available_at' => $school->parseLocal($data['available_at'] ?? null),
            'due_at' => $school->parseLocal($data['due_at'] ?? null),
            'max_score' => $data['max_score'],
            'submission_type' => $data['submission_type'],
            'allow_late' => $request->boolean('allow_late'),
            'max_attempts' => $data['max_attempts'],
        ];
    }

    /**
     * @return list<int>
     */
    private function studentIds(Request $request): array
    {
        return array_values(array_map('intval', (array) $request->input('student_ids', [])));
    }
}
