<?php

namespace Tests\Feature\Learning;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Learning\Models\LiveLesson;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class LiveLessonTest extends TestCase
{
    use BuildsAssessmentClass;

    private const URL = 'https://meet.example.com/abc-defg-hij';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->buildClass(); // Thursday 2026-12-10 09:00 UTC
        $this->school->update(['timezone' => 'Africa/Addis_Ababa']); // 12:00 local
    }

    private function schedule(array $data = [], ?User $as = null)
    {
        return $this->actingInSchool($as ?? $this->teacher, $this->school)->post("/classes/{$this->offering->id}/live-lessons", $data + [
            'title' => 'Fractions revision', 'starts_at' => '2026-12-10T14:00', 'minutes' => 40, 'mode' => 'online', 'meeting_url' => self::URL,
        ]);
    }

    private function lesson(): LiveLesson
    {
        $this->inSchool($this->school);

        return LiveLesson::latest('id')->firstOrFail();
    }

    private function parent(): User
    {
        $parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);
        app(CurrentSchool::class)->run($this->school, function () use ($parent) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $parent->id]);
            $link->update(['verified_at' => now()]);
        });

        return $parent;
    }

    public function test_teacher_schedules_and_students_join_only_when_it_is_time(): void
    {
        $this->schedule()->assertSessionHasNoErrors()->assertRedirect("/classes/{$this->offering->id}");

        $lesson = $this->lesson();
        $this->assertSame('2026-12-10 11:00:00', $lesson->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(40, $lesson->minutes());
        Notification::assertSentTo($this->studentUser, SchoolNotification::class);

        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->offering->id}")->assertOk()->assertSee('Fractions revision');

        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()
            ->assertSee('Fractions revision')->assertDontSee(self::URL)->assertSee('The link appears here 15 minutes before the start.');

        $parent = $this->parent();

        $this->travelTo('2026-12-10 10:50:00'); // 13:50 local
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()->assertSee(self::URL)->assertSee('Join the lesson');
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}")->assertOk()
            ->assertSee('Fractions revision')->assertDontSee(self::URL);

        $this->travelTo('2026-12-10 11:41:00'); // ended
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()->assertDontSee('Fractions revision');
    }

    public function test_times_links_and_clashes_are_checked(): void
    {
        $this->schedule(['starts_at' => '2026-12-10T10:00'])->assertSessionHasErrors('starts_at');
        $this->schedule(['starts_at' => '2027-04-01T10:00'])->assertSessionHasErrors('starts_at');
        $this->schedule(['minutes' => 5])->assertSessionHasErrors('minutes');
        $this->schedule(['minutes' => 300])->assertSessionHasErrors('minutes');
        $this->schedule(['meeting_url' => 'http://meet.example.com/x'])->assertSessionHasErrors('meeting_url');
        $this->schedule(['meeting_url' => 'javascript:alert(1)'])->assertSessionHasErrors('meeting_url');
        $this->schedule(['meeting_url' => 'https://user:pw@meet.example.com/x'])->assertSessionHasErrors('meeting_url');
        $this->schedule(['meeting_url' => ''])->assertSessionHasErrors('meeting_url');

        $this->schedule()->assertSessionHasNoErrors();
        $this->schedule(['starts_at' => '2026-12-10T14:30'])->assertSessionHasErrors('starts_at');

        // In a room: no link needed, and any link given is not kept.
        $this->schedule(['starts_at' => '2026-12-11T09:00', 'mode' => 'classroom', 'location' => 'Library'])->assertSessionHasNoErrors();
        $room = $this->lesson();
        $this->assertNull($room->meeting_url);
        $this->assertSame('Library', $room->location);
        $this->assertFalse($room->canJoin());
    }

    public function test_cancelling_tells_the_class_and_hides_the_link(): void
    {
        $this->schedule()->assertSessionHasNoErrors();
        $lesson = $this->lesson();
        Notification::fake();

        $this->actingInSchool($this->teacher, $this->school)->post("/live-lessons/{$lesson->id}/cancel", ['cancel_reason' => 'Teacher is ill'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($lesson->fresh()->isCancelled());
        Notification::assertSentTo($this->studentUser, SchoolNotification::class);

        $this->travelTo('2026-12-10 10:55:00');
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()
            ->assertSee('Cancelled')->assertSee('Teacher is ill')->assertDontSee(self::URL);

        $this->actingInSchool($this->teacher, $this->school)->post("/live-lessons/{$lesson->id}/cancel")->assertSessionHasErrors('lesson');

        // The time is free again.
        $this->schedule(['starts_at' => '2026-12-10T14:10'])->assertSessionHasNoErrors();
    }

    public function test_only_the_class_teacher_schedules_and_other_schools_are_hidden(): void
    {
        $this->schedule([], $this->otherTeacher)->assertForbidden();
        $this->schedule([], $this->studentUser)->assertForbidden();
        $this->schedule([], $this->admin)->assertSessionHasNoErrors(); // courses.manage_all
        $lesson = $this->lesson();

        $this->actingInSchool($this->otherTeacher, $this->school)->post("/live-lessons/{$lesson->id}/cancel")->assertForbidden();

        $other = School::factory()->create();
        $otherAdmin = $this->memberOf($other, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($otherAdmin, $other)->post("/live-lessons/{$lesson->id}/cancel")->assertNotFound();
        $this->assertFalse($lesson->fresh()->isCancelled());
    }

    public function test_the_api_gives_the_link_only_to_the_student_when_it_is_time(): void
    {
        $this->schedule()->assertSessionHasNoErrors();
        $parent = $this->parent();
        $studentToken = $this->studentUser->createToken('t')->plainTextToken;
        $parentToken = $parent->createToken('t')->plainTextToken;

        $get = function (string $token, string $url) {
            $this->app['auth']->forgetGuards();
            $this->flushHeaders();

            return $this->withToken($token)->getJson($url)->assertOk();
        };

        $get($studentToken, '/api/v1/student/agenda')->assertJsonPath('data.live_lessons.0.title', 'Fractions revision')->assertJsonPath('data.live_lessons.0.join_url', null);

        $this->travelTo('2026-12-10 10:50:00');
        $get($studentToken, '/api/v1/student/agenda')->assertJsonPath('data.live_lessons.0.join_url', self::URL);
        $get($parentToken, "/api/v1/children/{$this->student->id}/agenda")->assertJsonPath('data.live_lessons.0.join_url', null);
    }
}
