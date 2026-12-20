<?php

namespace Tests\Feature\ParentPortal;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\ParentPortal\Models\WeeklySummarySend;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class WeeklySummaryTest extends TestCase
{
    use BuildsAssessmentClass;

    private User $parent;

    private User $relative;

    protected function setUp(): void
    {
        parent::setUp();
        // Thursday, December 10, 2026.
        $this->buildClass();
        $this->parent = $this->guardian('+251911000071', true);
        $this->relative = $this->guardian('+251911000072', false);

        app(CurrentSchool::class)->run($this->school, function () {
            app(RecordAttendance::class)->handle($this->offering, Carbon::parse('2026-12-08'),
                [$this->student->id => ['status' => 'absent'], $this->classmate->id => ['status' => 'present']], true);
            app(RecordAttendance::class)->handle($this->offering, Carbon::parse('2026-12-09'),
                [$this->student->id => ['status' => 'present'], $this->classmate->id => ['status' => 'present']], true);

            $test = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Fractions test', 'term_id' => $this->term->id, 'assessment_type' => 'test', 'delivery' => 'paper',
                'max_score' => 20, 'weight' => 50, 'scheduled_at' => now()->subDays(3),
            ]);
            app(RecordMarks::class)->handle($test, [$this->student->id => ['score' => 15], $this->classmate->id => ['score' => 12]]);
            $test->update(['status' => AssessmentStatus::Published, 'published_at' => now()]);

            // Last week's marks are not this week's news.
            $old = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Old quiz', 'term_id' => $this->term->id, 'assessment_type' => 'quiz', 'delivery' => 'paper',
                'max_score' => 10, 'weight' => 10, 'scheduled_at' => now()->subDays(12),
            ]);
            app(RecordMarks::class)->handle($old, [$this->student->id => ['score' => 5], $this->classmate->id => ['score' => 5]]);
            $old->update(['status' => AssessmentStatus::Published, 'published_at' => now()->subDays(9)]);

            $next = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Geometry exam', 'term_id' => $this->term->id, 'assessment_type' => 'exam', 'delivery' => 'paper',
                'max_score' => 50, 'weight' => 40, 'scheduled_at' => Carbon::parse('2026-12-15 08:00'),
            ]);
            $next->update(['status' => AssessmentStatus::Scheduled]);
        });
    }

    private function guardian(string $phone, bool $academic): User
    {
        $user = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () use ($user, $academic, $phone) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Guardian '.$phone, 'relationship' => 'Mother', 'phone' => $phone]);
            $link->guardian->update(['user_id' => $user->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => $academic, 'can_receive_notifications' => true]);
        });

        return $user;
    }

    private function summaries(User $user)
    {
        return DatabaseNotification::where('notifiable_id', $user->id)->get()->filter(fn ($n) => $n->data['kind'] === SchoolNotification::KIND_SUMMARY)->values();
    }

    public function test_the_summary_goes_out_once_on_the_chosen_day_with_what_each_guardian_may_see(): void
    {
        // Thursday: not the day.
        $this->artisan('nataye:weekly-summaries')->expectsOutput('0 weekly summaries sent.');

        // Friday before 16:00: not yet.
        $this->travelTo(Carbon::parse('2026-12-11 15:00'));
        $this->artisan('nataye:weekly-summaries')->expectsOutput('0 weekly summaries sent.');

        $this->travelTo(Carbon::parse('2026-12-11 16:05'));
        $this->artisan('nataye:weekly-summaries')->expectsOutput('1 weekly summaries sent.');
        $this->artisan('nataye:weekly-summaries')->expectsOutput('0 weekly summaries sent.');

        $full = $this->summaries($this->parent)->sole();
        $this->assertSame("{$this->student->first_name}'s week", $full->data['title']);
        $this->assertStringContainsString('Absent 1 day (Tue).', $full->data['body']);
        $this->assertStringContainsString('1 new mark: Mathematics 75%.', $full->data['body']);
        $this->assertStringContainsString('Next week: Mathematics exam.', $full->data['body']);
        $this->assertStringEndsWith('/week?start=2026-12-07', $full->data['url']);

        // Without academic access: attendance only.
        $basic = $this->summaries($this->relative)->sole();
        $this->assertStringContainsString('Absent 1 day (Tue).', $basic->data['body']);
        $this->assertStringNotContainsString('mark', $basic->data['body']);

        app(CurrentSchool::class)->run($this->school, fn () => $this->assertSame(2, WeeklySummarySend::sole()->recipients));
    }

    public function test_a_school_can_turn_it_off_or_choose_another_day(): void
    {
        $this->actingInSchool($this->admin, $this->school)->get('/school/settings')->assertOk()->assertSee('Send families a weekly summary');
        $this->school->update(['settings_json' => array_merge($this->school->settings_json ?? [], ['weekly_summary' => false])]);

        $this->travelTo(Carbon::parse('2026-12-11 17:00'));
        $this->artisan('nataye:weekly-summaries')->expectsOutput('0 weekly summaries sent.');

        $this->school->update(['settings_json' => array_merge($this->school->settings_json, ['weekly_summary' => true, 'weekly_summary_day' => 6])]);
        $this->artisan('nataye:weekly-summaries')->expectsOutput('0 weekly summaries sent.');
        $this->travelTo(Carbon::parse('2026-12-12 18:00'));
        $this->artisan('nataye:weekly-summaries')->expectsOutput('1 weekly summaries sent.');
    }

    public function test_families_see_any_week_on_the_web_and_in_the_app(): void
    {
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/week")
            ->assertOk()->assertSee('Fractions test')->assertDontSee('Old quiz')->assertSee('Geometry exam')->assertSee('Tuesday, Dec 8');
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/week?start=2026-11-30")
            ->assertOk()->assertSee('Old quiz')->assertDontSee('Fractions test');
        $this->actingInSchool($this->relative, $this->school)->get("/family/{$this->student->id}/week")
            ->assertOk()->assertSee('Tuesday, Dec 8')->assertDontSee('Fractions test')->assertDontSee('New marks');

        Sanctum::actingAs($this->parent);
        $this->withHeader('X-School-Id', (string) $this->school->id)->getJson("/api/v1/children/{$this->student->id}/week")
            ->assertOk()
            ->assertJsonPath('data.week_start', '2026-12-07')
            ->assertJsonPath('data.attendance.absent_days.0', '2026-12-08')
            ->assertJsonPath('data.marks.0.title', 'Fractions test')
            ->assertJsonPath('data.next_tests.0.title', 'Geometry exam');
    }
}
