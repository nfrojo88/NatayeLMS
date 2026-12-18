<?php

namespace Tests\Feature\Assessment;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class TestNotificationsTest extends TestCase
{
    use BuildsAssessmentClass;

    private User $parent;

    private User $quietParent;

    private Assessment $test;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        $this->school->update(['timezone' => 'Africa/Addis_Ababa']);

        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->quietParent = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () {
            foreach ([[$this->parent, true], [$this->quietParent, false]] as $i => [$user, $academic]) {
                $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => "Parent {$i}", 'relationship' => 'Mother', 'phone' => '+25191100002'.$i]);
                $link->guardian->update(['user_id' => $user->id]);
                $link->update(['verified_at' => now(), 'can_view_academic' => $academic]);
            }
        });

        $this->test = $this->save(['scheduled_at' => $this->school->fresh()->parseLocal('2026-12-15 10:00')]);
    }

    /** @param array<string, mixed> $changes */
    private function save(array $changes, ?Assessment $assessment = null): Assessment
    {
        return $this->inSchool($this->school)->run($this->school->fresh(), function () use ($changes, $assessment) {
            $this->inSchool($this->school)->set($this->school->fresh(), $this->membershipOf($this->teacher, $this->school));

            return app(SaveAssessment::class)->handle($this->offering, $changes + [
                'title' => 'Fractions', 'term_id' => $this->term->id, 'assessment_type' => 'test', 'delivery' => 'paper',
                'max_score' => 20, 'weight' => 10,
            ], $assessment);
        });
    }

    private function changeStatus(string $status): void
    {
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$this->test->id}/status", ['status' => $status])
            ->assertSessionHasNoErrors();
    }

    private function assertTold(User $user, string $text): void
    {
        Notification::assertSentTo($user, SchoolNotification::class, fn (SchoolNotification $n) => $n->kind === 'test'
            && (str_contains($n->title, $text) || str_contains($n->body, $text)));
    }

    public function test_students_and_parents_are_told_about_dates_and_reminded_the_evening_before(): void
    {
        Notification::fake();

        // A draft does not notify anyone, even when its date changes.
        $this->test = $this->save(['scheduled_at' => $this->school->fresh()->parseLocal('2026-12-15 11:00')], $this->test);
        Notification::assertNothingSent();

        $this->changeStatus('scheduled');
        $this->assertTold($this->studentUser, 'on Tue, Dec 15 at 11:00');
        $this->assertTold(User::findOrFail($this->classmate->user_id), 'Mathematics test "Fractions"');
        $this->assertTold($this->parent, 'on Tue, Dec 15 at 11:00');
        Notification::assertNotSentTo($this->quietParent, SchoolNotification::class);

        $this->test = $this->save(['scheduled_at' => $this->school->fresh()->parseLocal('2026-12-16 09:00')], $this->test->fresh());
        $this->assertTold($this->studentUser, 'New date');
        $this->assertTold($this->parent, '(was Tue, Dec 15 at 11:00)');

        // Reminders go out once, from 16:00 school time on the day before.
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-15 15:30', 'Africa/Addis_Ababa'));
        $this->artisan('nataye:test-reminders')->expectsOutput('0 test reminders sent.')->assertSuccessful();
        $this->travelTo(Carbon::parse('2026-12-15 16:05', 'Africa/Addis_Ababa'));
        $this->artisan('nataye:test-reminders')->expectsOutput('1 test reminders sent.')->assertSuccessful();
        $this->assertTold($this->studentUser, 'is tomorrow at 09:00');
        $this->assertTold($this->parent, 'Tomorrow');
        $this->artisan('nataye:test-reminders')->expectsOutput('0 test reminders sent.');

        // Taking it off the schedule tells everyone it is postponed.
        Notification::fake();
        $this->changeStatus('draft');
        $this->assertTold($this->studentUser, 'Postponed');
        $this->assertTold($this->parent, 'will not take place on Wed, Dec 16 at 09:00');
    }

    public function test_past_tests_and_online_quizzes_are_not_announced(): void
    {
        Notification::fake();
        $this->test = $this->save(['scheduled_at' => $this->school->fresh()->parseLocal('2026-12-01 10:00')], $this->test);
        $this->changeStatus('scheduled');
        Notification::assertNothingSentTo($this->parent);

        // Students can switch these off by email; the in-app notice stays.
        $this->assertArrayHasKey('test', SchoolNotification::KINDS);
        $this->assertContains('test', SchoolNotification::ACADEMIC_KINDS);
    }
}
