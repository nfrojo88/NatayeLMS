<?php

namespace Tests\Feature\Communication;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Communication\Models\AnnouncementRead;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AnnouncementReadsTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $admin;

    private User $studentUser;

    private Student $student;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN, User::factory()->create(['name' => 'Head Admin']));
        $section = $this->section($this->school, $this->currentYear($this->school));
        $this->studentUser = User::factory()->create(['name' => 'Abel Student']);
        $this->student = $this->enrolledStudent($this->school, $section, $this->studentUser);
        $this->student->update(['first_name' => 'Abel', 'last_name' => 'Tesfaye']);

        $this->parent = User::factory()->create(['name' => 'Meron Parent']);
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Meron Parent', 'relationship' => 'Mother', 'phone' => '+251911223344']);
            Guardian::query()->update(['user_id' => $this->parent->id]);
            StudentGuardian::query()->update(['verified_at' => now()]);
        });
    }

    private function publish(string $audience = 'all'): Announcement
    {
        $this->actingInSchool($this->admin, $this->school)->post('/announcements', [
            'title' => 'Sports day', 'body' => 'Friday, all classes.', 'audience_type' => $audience, 'action' => 'publish',
        ])->assertSessionHasNoErrors();

        return app(CurrentSchool::class)->run($this->school, fn () => Announcement::latest('id')->firstOrFail());
    }

    private function reads(Announcement $announcement)
    {
        return app(CurrentSchool::class)->run($this->school, fn () => AnnouncementRead::where('announcement_id', $announcement->id)->get());
    }

    public function test_opening_an_announcement_records_one_read_and_clears_the_new_marker(): void
    {
        $announcement = $this->publish();

        $this->actingInSchool($this->parent, $this->school)->get('/announcements')
            ->assertSee(__('New'))
            ->assertSee('Sports day');

        $this->actingInSchool($this->parent, $this->school)->get("/announcements/{$announcement->id}")
            ->assertOk()
            ->assertSee(__('The school can see that you have opened this announcement.'));
        $first = $this->reads($announcement)->sole();

        $this->travel(2)->hours();
        $this->actingInSchool($this->parent, $this->school)->get("/announcements/{$announcement->id}")->assertOk();

        // Still one read, with the first time kept.
        $this->assertTrue($first->read_at->equalTo($this->reads($announcement)->sole()->read_at));
        $this->assertSame($this->parent->id, $first->user_id);

        $this->actingInSchool($this->parent, $this->school)->get('/announcements')
            ->assertDontSee('>'.__('New').'<', false);
    }

    public function test_author_sees_who_has_read_it_by_group_and_who_to_follow_up(): void
    {
        $announcement = $this->publish();
        $this->actingInSchool($this->parent, $this->school)->get("/announcements/{$announcement->id}")->assertOk();
        // The author opening it is not a read.
        $this->actingInSchool($this->admin, $this->school)->get("/announcements/{$announcement->id}")->assertOk();

        $this->actingInSchool($this->admin, $this->school)->get("/announcements/{$announcement->id}")
            ->assertSee(__('Who has read it'))
            ->assertSee(__('of :total have read it (:percent%)', ['total' => 2, 'percent' => 50]))
            ->assertSee(__('Not read yet'))
            ->assertSeeInOrder([__('Not read yet'), 'Abel Student'])
            ->assertDontSee('Meron Parent · ', false)
            ->assertDontSee(__('The school can see that you have opened this announcement.'));

        $this->assertCount(1, $this->reads($announcement));

        $this->actingInSchool($this->admin, $this->school)->get('/announcements/manage')
            ->assertSee(__('Read by'));
    }

    public function test_unread_parents_are_listed_with_their_children_and_phone_for_guardian_managers(): void
    {
        $announcement = $this->publish('parents');

        $this->actingInSchool($this->admin, $this->school)->get("/announcements/{$announcement->id}")
            ->assertSee('Meron Parent')
            ->assertSee('Abel Tesfaye · +251911223344');

        // A teacher who wrote a class announcement sees children but no phone numbers.
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $offering = app(CurrentSchool::class)->run($this->school, fn () => $this->offering(
            $this->school,
            $this->student->activeEnrollment()->first()->section,
            $this->subject($this->school),
            $this->membershipOf($teacher, $this->school)->id,
        ));
        $this->actingInSchool($teacher, $this->school)->post('/announcements', [
            'title' => 'Bring a calculator', 'body' => 'Tomorrow.', 'audience_type' => 'class', 'offering_ids' => [$offering->id], 'action' => 'publish',
        ])->assertSessionHasNoErrors();
        $classNote = app(CurrentSchool::class)->run($this->school, fn () => Announcement::latest('id')->firstOrFail());

        $this->actingInSchool($teacher, $this->school)->get("/announcements/{$classNote->id}")
            ->assertSee('Meron Parent')
            ->assertSee('Abel Tesfaye')
            ->assertDontSee('+251911223344');
    }

    public function test_readers_never_see_receipts_and_drafts_record_nothing(): void
    {
        $announcement = $this->publish();

        $this->actingInSchool($this->studentUser, $this->school)->get("/announcements/{$announcement->id}")
            ->assertOk()
            ->assertDontSee(__('Who has read it'))
            ->assertDontSee('Meron Parent');

        $this->actingInSchool($this->admin, $this->school)->post('/announcements', [
            'title' => 'Draft only', 'body' => 'Not yet.', 'audience_type' => 'all', 'action' => 'save',
        ]);
        $draft = app(CurrentSchool::class)->run($this->school, fn () => Announcement::where('title', 'Draft only')->firstOrFail());
        $this->actingInSchool($this->parent, $this->school)->get("/announcements/{$draft->id}")->assertNotFound();
        $this->actingInSchool($this->admin, $this->school)->get("/announcements/{$draft->id}")->assertDontSee(__('Who has read it'));
        $this->assertCount(0, $this->reads($draft));
    }

    public function test_the_app_marks_announcements_read_and_reports_read_state(): void
    {
        $announcement = $this->publish('students');
        $token = $this->studentUser->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/announcements')
            ->assertOk()->assertJsonPath('data.0.read', false);
        $this->withToken($token)->postJson("/api/v1/announcements/{$announcement->id}/read")->assertOk();
        $this->withToken($token)->getJson('/api/v1/announcements')->assertJsonPath('data.0.read', true);

        // A parent is not in a "students" audience.
        $parentToken = $this->parent->createToken('test')->plainTextToken;
        $this->withToken($parentToken)->postJson("/api/v1/announcements/{$announcement->id}/read")->assertNotFound();
        $this->assertSame([$this->studentUser->id], $this->reads($announcement)->pluck('user_id')->all());
    }

    public function test_announcements_of_another_school_cannot_be_marked_read(): void
    {
        $other = School::factory()->create();
        $otherAdmin = $this->memberOf($other, SystemRoles::SCHOOL_ADMIN);
        $this->memberOf($other, SystemRoles::PARENT, $this->parent);
        $this->actingInSchool($otherAdmin, $other)->post('/announcements', [
            'title' => 'Elsewhere', 'body' => 'Other school.', 'audience_type' => 'all', 'action' => 'publish',
        ]);
        $foreign = app(CurrentSchool::class)->run($other, fn () => Announcement::firstOrFail());

        $this->actingInSchool($this->parent, $this->school)->get("/announcements/{$foreign->id}")->assertNotFound();
        $token = $this->parent->createToken('test')->plainTextToken;
        $this->withToken($token)->withHeader('X-School-Id', (string) $this->school->id)
            ->postJson("/api/v1/announcements/{$foreign->id}/read")->assertNotFound();
        $this->assertCount(0, app(CurrentSchool::class)->run($other, fn () => AnnouncementRead::all()));
    }

    public function withToken(string $token, string $type = 'Bearer'): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return parent::withToken($token, $type);
    }
}
