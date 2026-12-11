<?php

namespace Tests\Feature\Communication;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Models\Announcement;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $admin;

    private User $teacher;

    private User $studentUser;

    private Student $student;

    private Section $section;

    private ClassOffering $offering;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $year);
        $this->offering = $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->studentUser = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $this->section, $this->studentUser);
    }

    private function announce(User $user, array $data)
    {
        return $this->actingInSchool($user, $this->school)->post('/announcements', $data + [
            'title' => 'Sports day', 'body' => 'Friday, all classes.', 'action' => 'publish',
        ]);
    }

    private function feed(User $user)
    {
        return $this->actingInSchool($user, $this->school)->get('/announcements')->assertOk();
    }

    private function verifiedParent(Student $student): User
    {
        $parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);

        app(CurrentSchool::class)->run($this->school, function () use ($student, $parent) {
            app(LinkGuardian::class)->handle($student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000000']);
            Guardian::query()->update(['user_id' => $parent->id]);
            StudentGuardian::query()->update(['verified_at' => now()]);
        });

        return $parent;
    }

    public function test_publishing_notifies_the_audience_in_the_current_school(): void
    {
        $this->announce($this->admin, ['audience_type' => 'students'])->assertSessionHasNoErrors();

        $notification = DatabaseNotification::where('notifiable_id', $this->studentUser->id)->sole();
        $this->assertSame($this->school->id, $notification->school_id);
        $this->assertSame('Sports day', $notification->data['title']);

        // Staff are not in a "students" audience; the author is never notified.
        $this->assertSame(0, DatabaseNotification::whereIn('notifiable_id', [$this->teacher->id, $this->admin->id])->count());

        $this->feed($this->studentUser)->assertSee('Sports day');
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertSee('Sports day');
    }

    public function test_students_do_not_see_staff_announcements_but_staff_see_everything(): void
    {
        $this->announce($this->admin, ['audience_type' => 'staff', 'title' => 'Staff meeting'])->assertSessionHasNoErrors();
        $this->announce($this->admin, ['audience_type' => 'parents', 'title' => 'Parents evening'])->assertSessionHasNoErrors();

        $this->feed($this->studentUser)->assertDontSee('Staff meeting')->assertDontSee('Parents evening');
        $this->feed($this->teacher)->assertSee('Staff meeting')->assertSee('Parents evening');

        $this->inSchool($this->school);
        $staff = Announcement::where('title', 'Staff meeting')->sole();
        $this->actingInSchool($this->studentUser, $this->school)->get("/announcements/{$staff->id}")->assertNotFound();
        $this->assertTrue(DatabaseNotification::where('notifiable_id', $this->teacher->id)->exists());
    }

    public function test_class_announcements_reach_the_class_and_verified_guardians_only(): void
    {
        $parent = $this->verifiedParent($this->student);
        $otherSection = $this->section($this->school, $this->section->academicYear, 1, 'B');
        $otherUser = User::factory()->create();
        $this->enrolledStudent($this->school, $otherSection, $otherUser);

        $this->announce($this->teacher, ['audience_type' => 'class', 'offering_ids' => [$this->offering->id], 'title' => 'Bring rulers'])
            ->assertSessionHasNoErrors();

        $this->feed($this->studentUser)->assertSee('Bring rulers');
        $this->feed($parent)->assertSee('Bring rulers');
        $this->feed($otherUser)->assertDontSee('Bring rulers');

        $this->assertTrue(DatabaseNotification::where('notifiable_id', $parent->id)->exists());
        $this->assertFalse(DatabaseNotification::where('notifiable_id', $otherUser->id)->exists());
    }

    public function test_teachers_may_only_announce_to_their_own_classes(): void
    {
        $this->announce($this->teacher, ['audience_type' => 'all'])->assertSessionHasErrors('audience_type');

        $otherOffering = $this->offering($this->school, $this->section, $this->subject($this->school, 'English', 'ENG'));
        $this->announce($this->teacher, ['audience_type' => 'class', 'offering_ids' => [$otherOffering->id]])
            ->assertSessionHasErrors('offering_ids.0');

        $this->actingInSchool($this->studentUser, $this->school)->get('/announcements/create')->assertForbidden();
    }

    public function test_drafts_and_expired_announcements_are_hidden(): void
    {
        $this->announce($this->admin, ['audience_type' => 'all', 'title' => 'Draft notice', 'action' => 'save'])->assertSessionHasNoErrors();
        $this->announce($this->admin, ['audience_type' => 'all', 'title' => 'Short notice', 'expires_at' => now($this->school->timezone)->addHour()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();

        $this->assertSame(0, DatabaseNotification::where('data', 'like', '%Draft notice%')->count());
        $this->feed($this->studentUser)->assertDontSee('Draft notice')->assertSee('Short notice');

        $this->announce($this->admin, ['audience_type' => 'all', 'expires_at' => now($this->school->timezone)->subMinute()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('expires_at');

        $this->travel(2)->hours();
        $this->feed($this->studentUser)->assertDontSee('Short notice');
    }

    public function test_notifications_page_opens_and_marks_read(): void
    {
        $this->announce($this->admin, ['audience_type' => 'all'])->assertSessionHasNoErrors();
        $notification = DatabaseNotification::where('notifiable_id', $this->studentUser->id)->sole();

        $this->actingInSchool($this->studentUser, $this->school)->get('/notifications')->assertOk()->assertSee('Sports day');
        $this->actingInSchool($this->teacher, $this->school)->post("/notifications/{$notification->id}")->assertNotFound();

        $this->actingInSchool($this->studentUser, $this->school)->post("/notifications/{$notification->id}")
            ->assertRedirectContains('/announcements/');
        $this->assertNotNull($notification->refresh()->read_at);

        // Another school's notifications are not listed.
        $otherSchool = School::factory()->create();
        $this->memberOf($otherSchool, SystemRoles::STUDENT, $this->studentUser);
        $this->actingInSchool($this->studentUser, $otherSchool)->get('/notifications')->assertOk()->assertDontSee('Sports day');
    }
}
