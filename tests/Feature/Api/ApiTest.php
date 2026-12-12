<?php

namespace Tests\Feature\Api;

use App\Domains\Access\SystemRoles;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Models\Video;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use BuildsAssessmentClass;

    private Course $course;

    /** @var array<string, Lesson> */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        $this->studentUser->update(['password' => Hash::make('secret-pass')]);

        app(CurrentSchool::class)->run($this->school, function () {
            $this->course = app(CreateCourseForOffering::class)->handle($this->offering)->course;
            $this->course->update(['status' => 'published']);
            $unit = $this->course->modules()->create(['title' => 'Unit 1', 'sequence' => 1, 'is_published' => true]);
            $this->lessons = [
                'first' => $unit->lessons()->create(['title' => 'First lesson', 'sequence' => 1, 'is_published' => true, 'published_at' => now(), 'content_body' => '**Hello**']),
                'draft' => $unit->lessons()->create(['title' => 'Draft lesson', 'sequence' => 2, 'is_published' => false]),
            ];
        });
    }

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /**
     * Each call is a fresh app request: no remembered user or headers.
     */
    public function withToken(string $token, string $type = 'Bearer'): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return parent::withToken($token, $type);
    }

    public function test_sign_in_issues_a_token_and_sign_out_revokes_it(): void
    {
        $this->postJson('/api/v1/auth/token', ['email' => $this->studentUser->email, 'password' => 'wrong', 'device_name' => 'Phone'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $response = $this->postJson('/api/v1/auth/token', [
            'email' => strtoupper($this->studentUser->email), 'password' => 'secret-pass', 'device_name' => 'Abel phone',
        ])->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.schools.0.id', $this->school->id)
            ->assertJsonPath('user.schools.0.roles.0', SystemRoles::STUDENT);

        $token = $response->json('token');
        $this->assertNotNull(PersonalAccessToken::sole()->expires_at);

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.id', $this->studentUser->id);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertSame(0, PersonalAccessToken::count());

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_unauthenticated_and_suspended_users_are_refused(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->getJson('/api/v1/student/courses')->assertUnauthorized();

        $token = $this->token($this->studentUser);
        $this->studentUser->update(['status' => 'suspended']);

        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
        $this->assertSame(0, PersonalAccessToken::count());

        $this->postJson('/api/v1/auth/token', ['email' => $this->studentUser->email, 'password' => 'secret-pass', 'device_name' => 'x'])
            ->assertUnprocessable();
    }

    public function test_school_is_chosen_by_header_and_membership_is_checked(): void
    {
        $token = $this->token($this->studentUser);

        // One school: no header needed.
        $this->withToken($token)->getJson('/api/v1/student/courses')->assertOk();

        // A school the user does not belong to.
        $other = School::factory()->create();
        $this->withToken($token)->withHeader('X-School-Id', (string) $other->id)->getJson('/api/v1/student/courses')->assertForbidden();

        // Two schools: the header is required.
        $this->memberOf($other, SystemRoles::PARENT, $this->studentUser);
        $this->withToken($token)->getJson('/api/v1/student/courses')->assertStatus(409)->assertJsonCount(2, 'schools');
        $this->withToken($token)->withHeader('X-School-Id', (string) $this->school->id)->getJson('/api/v1/student/courses')->assertOk();
    }

    public function test_student_reads_courses_and_lessons_and_records_progress(): void
    {
        $token = $this->token($this->studentUser);

        $this->withToken($token)->getJson('/api/v1/student/courses')->assertOk()
            ->assertJsonPath('data.0.id', $this->course->id)
            ->assertJsonPath('data.0.lessons_total', 1)
            ->assertJsonPath('data.0.next_lesson_id', $this->lessons['first']->id);

        $this->withToken($token)->getJson("/api/v1/student/courses/{$this->course->id}")->assertOk()
            ->assertJsonPath('data.modules.0.lessons.0.title', 'First lesson')
            ->assertJsonMissing(['title' => 'Draft lesson']);

        $this->withToken($token)->getJson("/api/v1/student/lessons/{$this->lessons['first']->id}")->assertOk()
            ->assertJsonPath('data.content_html', "<p><strong>Hello</strong></p>\n");
        $this->withToken($token)->getJson("/api/v1/student/lessons/{$this->lessons['draft']->id}")->assertNotFound();

        $this->withToken($token)->postJson("/api/v1/student/lessons/{$this->lessons['first']->id}/complete")->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->inSchool($this->school);
        $this->assertTrue(LessonProgress::sole()->isCompleted());

        // Teachers are not students.
        $this->withToken($this->token($this->teacher))->getJson('/api/v1/student/courses')->assertForbidden();
    }

    public function test_student_only_sees_published_results(): void
    {
        $result = app(CurrentSchool::class)->run($this->school, fn () => StudentSubjectResult::create([
            'student_id' => $this->student->id, 'class_offering_id' => $this->offering->id, 'term_id' => $this->term->id,
            'raw_score' => 80, 'maximum_score' => 100, 'percentage' => 80, 'grade_label' => 'A', 'status' => 'approved', 'calculated_at' => now(),
        ]));

        $this->withToken($this->token($this->studentUser))->getJson('/api/v1/student/results')->assertOk()
            ->assertJsonCount(0, 'data.subject_results');

        app(CurrentSchool::class)->run($this->school, fn () => $result->update(['status' => 'published', 'published_at' => now()]));

        $this->withToken($this->token($this->studentUser))->getJson('/api/v1/student/results')->assertOk()
            ->assertJsonCount(1, 'data.subject_results')
            ->assertJsonPath('data.subject_results.0.grade', 'A');
    }

    public function test_parent_sees_only_verified_linked_children(): void
    {
        $parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);

        app(CurrentSchool::class)->run($this->school, function () use ($parent) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });

        $token = $this->token($parent);

        $this->withToken($token)->getJson('/api/v1/children')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->student->id);

        $this->withToken($token)->getJson("/api/v1/children/{$this->student->id}")->assertOk()
            ->assertJsonPath('data.can_view_academic', false)
            ->assertJsonMissingPath('data.subject_results');

        $this->withToken($token)->getJson("/api/v1/children/{$this->classmate->id}")->assertNotFound();
        $this->withToken($this->token($this->studentUser))->getJson('/api/v1/children')->assertForbidden();
    }

    public function test_video_library_and_progress(): void
    {
        $video = app(CurrentSchool::class)->run($this->school, fn () => Video::create([
            'title' => 'Fractions', 'video_provider' => 'youtube', 'provider_video_id' => 'dQw4w9WgXcQ',
            'visibility' => 'school', 'status' => VideoStatus::Published, 'published_at' => now(),
            'duration_seconds' => 100, 'created_by_user_id' => $this->teacher->id,
        ]));
        $draft = app(CurrentSchool::class)->run($this->school, fn () => Video::create([
            'title' => 'Unfinished', 'video_provider' => 'youtube', 'provider_video_id' => 'aaaaaaaaaaa',
            'visibility' => 'school', 'created_by_user_id' => $this->teacher->id,
        ]));

        $token = $this->token($this->studentUser);

        $this->withToken($token)->getJson('/api/v1/videos')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.youtube_id', 'dQw4w9WgXcQ');
        $this->withToken($token)->getJson("/api/v1/videos/{$draft->id}")->assertForbidden();

        $this->withToken($token)->postJson("/api/v1/videos/{$video->id}/progress", ['position' => 95])->assertOk()
            ->assertJsonPath('data.completed', true);
        $this->withToken($token)->getJson("/api/v1/videos/{$video->id}")->assertJsonPath('data.progress.position', 95);
    }

    public function test_data_does_not_leak_between_schools(): void
    {
        $other = School::factory()->create();
        $outsider = User::factory()->create();
        $this->memberOf($other, SystemRoles::STUDENT, $outsider);
        $token = $this->token($outsider);

        $this->withToken($token)->getJson("/api/v1/student/courses/{$this->course->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/v1/student/lessons/{$this->lessons['first']->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/v1/children/{$this->student->id}")->assertNotFound();
    }
}
