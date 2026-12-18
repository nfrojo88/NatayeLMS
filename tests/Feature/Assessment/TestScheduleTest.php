<?php

namespace Tests\Feature\Assessment;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class TestScheduleTest extends TestCase
{
    use BuildsAssessmentClass;

    private User $parent;

    private StudentGuardian $link;

    private Assessment $mathTest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        $english = $this->offering($this->school, $this->section, $this->subject($this->school, 'English', 'ENG'), $this->membershipOf($this->otherTeacher, $this->school)->id);

        $this->inSchool($this->school)->run($this->school, function () use ($english) {
            $this->inSchool($this->school)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $make = function ($offering, string $title, string $type, string $delivery, string $at, AssessmentStatus $status) {
                $a = app(SaveAssessment::class)->handle($offering, [
                    'title' => $title, 'term_id' => $this->term->id, 'assessment_type' => $type, 'delivery' => $delivery,
                    'max_score' => 20, 'weight' => 10, 'scheduled_at' => $at,
                ]);
                $a->forceFill(['status' => $status])->save();

                return $a;
            };

            $this->mathTest = $make($this->offering, 'Fractions test', 'test', 'paper', '2026-12-15 10:00', AssessmentStatus::Scheduled);
            $make($english, 'Reading exam', 'exam', 'paper', '2026-12-15 13:00', AssessmentStatus::Scheduled);
            $make($this->offering, 'Secret draft test', 'test', 'paper', '2026-12-16 10:00', AssessmentStatus::Draft);
            $make($this->offering, 'Online quiz', 'quiz', 'online', '2026-12-17 10:00', AssessmentStatus::Scheduled);
            $make($this->offering, 'Final exam', 'exam', 'paper', '2027-01-20 09:00', AssessmentStatus::Scheduled);
        });

        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () {
            $this->link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'A parent', 'relationship' => 'Father', 'phone' => '+251911000011']);
            $this->link->guardian->update(['user_id' => $this->parent->id]);
            $this->link->update(['verified_at' => now(), 'can_view_academic' => true]);
        });
    }

    public function test_students_and_parents_see_coming_tests(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()
            ->assertSee('Coming tests and exams')->assertSee('Fractions test')->assertSee('Reading exam')
            ->assertDontSee('Secret draft test')->assertDontSee('Final exam');

        $family = "/family/{$this->student->id}";
        $this->actingInSchool($this->parent, $this->school)->get($family)->assertOk()
            ->assertSee('Fractions test')->assertSee('Tue, Dec 15');

        Sanctum::actingAs($this->studentUser);
        $tests = $this->withHeader('X-School-Id', (string) $this->school->id)->getJson('/api/v1/student/agenda')->assertOk()->json('data.tests');
        $this->assertSame(['Fractions test', 'Reading exam'], array_column($tests, 'title'));
        $this->assertSame('English', $tests[1]['subject']);

        // Without academic access, parents do not see tests.
        $this->link->update(['can_view_academic' => false]);
        $this->actingInSchool($this->parent, $this->school)->get($family)->assertOk()->assertDontSee('Fractions test');
        Sanctum::actingAs($this->parent);
        $this->assertNull($this->withHeader('X-School-Id', (string) $this->school->id)
            ->getJson("/api/v1/children/{$this->student->id}/agenda")->assertOk()->json('data.tests'));
    }

    public function test_staff_print_the_schedule_and_see_same_day_tests(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get("/assessments/{$this->mathTest->id}")->assertOk()
            ->assertSee('has another test that day')->assertSee('English · Reading exam');

        $url = "/academics/sections/{$this->section->id}/tests";
        $this->actingInSchool($this->teacher, $this->school)->get($url)->assertOk()
            ->assertSee('Fractions test')->assertSee('Reading exam')->assertSee('2 tests')
            ->assertDontSee('Secret draft test')->assertDontSee('Final exam');
        $this->actingInSchool($this->teacher, $this->school)->get($url.'?from=2027-01-01&to=2027-01-31')->assertOk()
            ->assertSee('Final exam')->assertDontSee('Fractions test');
        $this->actingInSchool($this->teacher, $this->school)->get($url.'?from=2027-01-31&to=2027-01-01')->assertSessionHasErrors('to');

        $this->actingInSchool($this->studentUser, $this->school)->get($url)->assertForbidden();
    }
}
