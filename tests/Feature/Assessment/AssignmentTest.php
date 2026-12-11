<?php

namespace Tests\Feature\Assessment;

use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Assignments\Models\SubmissionFile;
use App\Http\Controllers\School\Assessment\AssignmentController;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
    }

    private function createAssignment(array $data = []): Assignment
    {
        $this->actingInSchool($this->teacher, $this->school)
            ->post("/classes/{$this->offering->id}/assignments", $data + [
                'title' => 'Essay', 'instructions' => 'Write about rain.', 'due_at' => '2026-12-17T10:00',
                'max_score' => 10, 'submission_type' => 'text_and_file', 'allow_late' => '1', 'max_attempts' => 1,
            ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);

        return Assignment::latest('id')->firstOrFail();
    }

    private function publish(Assignment $assignment): void
    {
        $this->actingInSchool($this->teacher, $this->school)->post("/assignments/{$assignment->id}/publish")->assertSessionHasNoErrors();
    }

    public function test_teacher_creates_and_publishes_and_students_are_notified(): void
    {
        $assignment = $this->createAssignment();
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/assignments')->assertDontSee('Essay');

        $this->publish($assignment);

        $this->assertSame(1, DatabaseNotification::where('notifiable_id', $this->studentUser->id)->count());
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/assignments')->assertOk()->assertSee('Essay');
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/assignments/{$assignment->id}")->assertForbidden();
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/classes/{$this->offering->id}/assignments/create")->assertForbidden();
    }

    public function test_submission_grading_and_release(): void
    {
        $assignment = $this->createAssignment();
        $this->publish($assignment);

        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/assignments/{$assignment->id}/submit", [
            'text_response' => 'Rain falls from clouds.',
            'files' => [UploadedFile::fake()->create('essay.pdf', 50, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $submission = AssignmentSubmission::firstOrFail();
        $file = SubmissionFile::firstOrFail();
        Storage::disk('local')->assertExists($file->storage_key);
        $this->assertStringStartsWith("schools/{$this->school->id}/submissions/", $file->storage_key);

        // One attempt only.
        $this->actingInSchool($this->studentUser, $this->school)
            ->post("/learn/assignments/{$assignment->id}/submit", ['text_response' => 'Again'])
            ->assertSessionHasErrors();

        $this->actingInSchool($this->teacher, $this->school)
            ->put("/submissions/{$submission->id}/grade", ['score' => 11])->assertSessionHasErrors('score');
        $this->actingInSchool($this->teacher, $this->school)
            ->put("/submissions/{$submission->id}/grade", ['score' => 8, 'feedback' => 'Good work'])->assertSessionHasNoErrors();

        // Not released yet.
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/results')->assertDontSee('Good work')->assertSee('No grades released yet.');

        $this->actingInSchool($this->teacher, $this->school)->post("/assignments/{$assignment->id}/release")->assertSessionHasNoErrors();
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/assignments/{$assignment->id}")->assertSee('Good work')->assertSee('8 / 10');
    }

    public function test_files_download_only_for_the_owner_and_the_teacher(): void
    {
        $assignment = $this->createAssignment();
        $this->publish($assignment);
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/assignments/{$assignment->id}/submit", [
            'files' => [UploadedFile::fake()->create('work.pdf', 20, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $url = AssignmentController::fileUrl(SubmissionFile::firstOrFail());

        $this->actingInSchool($this->studentUser, $this->school)->get($url)->assertOk();
        $this->actingInSchool($this->teacher, $this->school)->get($url)->assertOk();
        $this->actingInSchool(User::findOrFail($this->classmate->user_id), $this->school)->get($url)->assertForbidden();
        $this->actingInSchool($this->otherTeacher, $this->school)->get($url)->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get(strtok($url, '?'))->assertForbidden();
    }

    public function test_assignment_for_selected_students_is_hidden_from_others(): void
    {
        $assignment = $this->createAssignment(['title' => 'Extra practice', 'student_ids' => [$this->classmate->id]]);
        $this->publish($assignment);

        $classmateUser = User::findOrFail($this->classmate->user_id);
        $this->actingInSchool($classmateUser, $this->school)->get("/learn/assignments/{$assignment->id}")->assertOk();
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/assignments/{$assignment->id}")->assertNotFound();
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/assignments')->assertDontSee('Extra practice');
    }

    public function test_late_and_closed_rules(): void
    {
        $assignment = $this->createAssignment(['allow_late' => '0', 'due_at' => '2026-12-11T10:00']);
        $this->publish($assignment);
        $this->travelTo(now()->addDays(2));

        $this->actingInSchool($this->studentUser, $this->school)
            ->post("/learn/assignments/{$assignment->id}/submit", ['text_response' => 'Late'])
            ->assertSessionHasErrors();

        $this->actingInSchool($this->teacher, $this->school)->post("/assignments/{$assignment->id}/close")->assertSessionHasNoErrors();
        $this->actingInSchool($this->teacher, $this->school)
            ->put("/assignments/{$assignment->id}", ['title' => 'x', 'max_score' => 5, 'submission_type' => 'text', 'max_attempts' => 1])
            ->assertSessionHasErrors('title');
    }
}
