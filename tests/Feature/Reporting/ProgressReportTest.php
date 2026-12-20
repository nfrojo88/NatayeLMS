<?php

namespace Tests\Feature\Reporting;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Reporting\StudentProgress;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ProgressReportTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();

        app(CurrentSchool::class)->run($this->school, function () {
            $mark = function (string $title, float $max, float $weight, array $scores, AssessmentStatus $status) {
                $test = app(SaveAssessment::class)->handle($this->offering, [
                    'title' => $title, 'term_id' => $this->term->id, 'assessment_type' => 'test', 'delivery' => 'paper',
                    'max_score' => $max, 'weight' => $weight, 'scheduled_at' => now()->subWeeks(2),
                ]);
                app(RecordMarks::class)->handle($test, [$this->student->id => ['score' => $scores[0]], $this->classmate->id => ['score' => $scores[1]]]);
                $test->update(['status' => $status]);
            };
            $mark('Unit 1 test', 20, 40, [18, 10], AssessmentStatus::Published);
            $mark('Unit 2 test', 50, 60, [20, 40], AssessmentStatus::Published);
            // Not released yet: never in the report.
            $mark('Secret test', 10, 50, [0, 10], AssessmentStatus::Graded);

            Assignment::create([
                'class_offering_id' => $this->offering->id, 'title' => 'Worksheet', 'instructions' => 'Do it.',
                'available_at' => now()->subWeeks(2), 'due_at' => now()->subWeek(), 'max_score' => 10,
                'submission_type' => 'text', 'allow_late' => true, 'max_attempts' => 1,
                'status' => AssignmentStatus::Published, 'published_at' => now()->subWeeks(2),
            ]);
        });
    }

    private function parent(bool $academic): User
    {
        $user = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () use ($user, $academic) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000077']);
            $link->guardian->update(['user_id' => $user->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => $academic]);
        });

        return $user;
    }

    public function test_the_report_uses_released_marks_weighted_and_compared_with_the_class(): void
    {
        $report = app(CurrentSchool::class)->run($this->school, fn () => app(StudentProgress::class)->build($this->student, $this->school));

        $subject = $report['subjects']->sole();
        // (90% × 40 + 40% × 60) / 100 and the class: (70% × 40 + 60% × 60) / 100.
        $this->assertEquals(60.0, $subject['average']);
        $this->assertEquals(64.0, $subject['classAverage']);
        $this->assertSame('on_track', $subject['status']);
        $this->assertCount(2, $subject['marks']);
        $this->assertSame(['set' => 1, 'submitted' => 0, 'late' => 0, 'missing' => 1], $subject['homework']);
        $this->assertSame(['set' => 1, 'submitted' => 0, 'late' => 0, 'missing' => 1], $report['homework']);
        $this->assertContains('1 piece of Mathematics homework was not handed in.', array_column($report['advice'], 'text'));

        // The classmate: (50% × 40 + 80% × 60) / 100.
        $other = app(CurrentSchool::class)->run($this->school, fn () => app(StudentProgress::class)->build($this->classmate, $this->school));
        $this->assertEquals(68.0, $other['subjects']->sole()['average']);
        $this->assertSame([], $other['toWorkOn']->all());
    }

    public function test_guardians_with_academic_access_and_the_student_see_the_report(): void
    {
        $parent = $this->parent(true);
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}/progress")
            ->assertOk()->assertSee('60%')->assertSee('Class 64%')->assertSee('Unit 2 test')->assertDontSee('Secret test')
            ->assertSee('What to do next');
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}/progress/print")
            ->assertOk()->assertSee('Unit 1 test');
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}")
            ->assertSee("{$this->student->first_name}'s progress report");

        $this->actingInSchool($parent, $this->school)->get("/family/{$this->classmate->id}/progress")->assertNotFound();
        app(CurrentSchool::class)->run($this->school, fn () => StudentGuardian::query()->update(['can_view_academic' => false]));
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}/progress")->assertForbidden();

        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/progress')
            ->assertOk()->assertSee('My progress')->assertSee('60%');
    }

    public function test_staff_access_is_limited_to_leaders_and_the_students_teachers(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get("/students/{$this->student->id}/progress")->assertOk()->assertSee('Unit 1 test');
        $this->actingInSchool($this->admin, $this->school)->get("/students/{$this->student->id}/progress/print")->assertOk();
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/students/{$this->student->id}/progress")->assertForbidden();
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::ACCOUNTANT), $this->school)
            ->get("/students/{$this->student->id}/progress")->assertForbidden();
    }

    public function test_the_app_api_returns_the_report(): void
    {
        $parent = $this->parent(true);
        Sanctum::actingAs($parent);

        $this->withHeader('X-School-Id', (string) $this->school->id)->getJson("/api/v1/children/{$this->student->id}/progress")
            ->assertOk()
            ->assertJsonPath('data.term.name', 'Semester 1')
            ->assertJsonPath('data.subjects.0.average', 60)
            ->assertJsonPath('data.subjects.0.class_average', 64)
            ->assertJsonPath('data.homework.missing', 1)
            ->assertJsonCount(2, 'data.subjects.0.marks');
    }
}
