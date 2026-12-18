<?php

namespace Tests\Feature\Activities;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Activities\Models\Club;
use App\Domains\Activities\Models\ClubMember;
use App\Domains\Activities\Models\ClubNotice;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class ClubTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private AcademicYear $year;

    private Section $section;

    private User $director;

    private User $leader;

    private User $pupil;

    private Student $student;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->leader = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $this->year);
        $this->pupil = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $this->section, $this->pupil);

        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function createClub(array $data = []): Club
    {
        $this->actingInSchool($this->director, $this->school)->post('/clubs', $data + [
            'name' => 'Chess club', 'meets' => 'Wednesdays 15:30, Room 4', 'open_to_join' => '1',
            'leader_membership_id' => $this->membershipOf($this->leader, $this->school)->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Club::withoutGlobalScopes()->latest('id')->first();
    }

    private function asPupil()
    {
        return $this->actingInSchool($this->pupil, $this->school);
    }

    public function test_director_sets_up_and_students_join(): void
    {
        $club = $this->createClub(['capacity' => 2]);
        $this->assertTrue($club->open_to_join);
        $this->actingInSchool($this->director, $this->school)->post('/clubs', ['name' => 'X', 'leader_membership_id' => $this->membershipOf($this->director, $this->school)->id])
            ->assertSessionHasErrors('leader_membership_id');

        $this->asPupil()->get('/learn/clubs')->assertOk()->assertSee('Chess club')->assertSee('2 places left');
        $this->asPupil()->post("/learn/clubs/{$club->id}/join")->assertSessionHas('status', 'You joined Chess club.');
        $this->asPupil()->post("/learn/clubs/{$club->id}/join")->assertSessionHasErrors('club');
        $this->asPupil()->get('/learn/clubs')->assertSee('Leave');

        // The club fills up; nobody else can join, even when the leader adds them.
        $second = $this->enrolledStudent($this->school, $this->section);
        $third = $this->enrolledStudent($this->school, $this->section);
        $this->actingInSchool($this->leader, $this->school)->post("/clubs/{$club->id}/members", ['admission_number' => $second->admission_number])
            ->assertSessionHas('status', "{$second->fullName()} joined Chess club.");
        $this->actingInSchool($this->leader, $this->school)->post("/clubs/{$club->id}/members", ['admission_number' => $third->admission_number])
            ->assertSessionHasErrors(['admission_number' => 'This club is full.']);
        $this->actingInSchool($this->director, $this->school)->put("/clubs/{$club->id}", ['name' => 'Chess club', 'capacity' => 1, 'open_to_join' => '1'])
            ->assertSessionHasErrors('capacity');

        // The family sees the club; another parent may not look.
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")->assertSee(route('family.clubs', $this->student), false);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/clubs")->assertOk()->assertSee('Chess club')->assertDontSee('Leave');
        $stranger = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($stranger, $this->school)->get("/family/{$this->student->id}/clubs")->assertNotFound();

        $this->asPupil()->post("/learn/clubs/{$club->id}/leave")->assertSessionHas('status', 'You left Chess club.');
        $this->assertSame(1, ClubMember::withoutGlobalScopes()->count());
    }

    public function test_limits_on_joining(): void
    {
        $closed = $this->createClub(['name' => 'Choir', 'open_to_join' => '0']);
        $this->asPupil()->post("/learn/clubs/{$closed->id}/join")->assertSessionHasErrors(['club' => 'Ask the club leader to add you.']);
        $this->actingInSchool($this->leader, $this->school)->post("/clubs/{$closed->id}/members", ['admission_number' => $this->student->admission_number])
            ->assertSessionHasNoErrors();

        foreach (['Football', 'Drama'] as $name) {
            $club = $this->createClub(['name' => $name]);
            $this->asPupil()->post("/learn/clubs/{$club->id}/join")->assertSessionHasNoErrors();
        }
        $fourth = $this->createClub(['name' => 'Science']);
        $this->asPupil()->post("/learn/clubs/{$fourth->id}/join")->assertSessionHasErrors(['club' => "{$this->student->first_name} is already in 3 clubs."]);
        $this->asPupil()->get('/learn/clubs')->assertSee('You can be in 3 clubs at once.');

        // A closed club no longer counts and is hidden.
        $this->actingInSchool($this->director, $this->school)->post("/clubs/{$closed->id}/close")->assertRedirect('/clubs');
        $this->asPupil()->get('/learn/clubs')->assertDontSee('Choir');
        $this->asPupil()->post("/learn/clubs/{$fourth->id}/join")->assertSessionHasNoErrors();
        $this->asPupil()->post("/learn/clubs/{$closed->id}/join")->assertSessionHasErrors('club');
    }

    public function test_leader_posts_notices_and_only_runs_own_club(): void
    {
        Notification::fake();
        $club = $this->createClub();
        $this->asPupil()->post("/learn/clubs/{$club->id}/join");

        $this->actingInSchool($this->leader, $this->school)->get('/clubs')->assertOk()->assertSee('Chess club')->assertDontSee('New club');
        $this->actingInSchool($this->leader, $this->school)->get("/clubs/{$club->id}")->assertOk()->assertDontSee('Edit club');
        $this->actingInSchool($this->leader, $this->school)->post("/clubs/{$club->id}/notices", ['body' => 'No meeting this week.'])
            ->assertSessionHas('status', 'Notice sent to the members and their families.');
        $this->assertSame(1, ClubNotice::withoutGlobalScopes()->count());
        Notification::assertSentTo($this->pupil, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_CLUB && $n->title === 'Club notice: Chess club');
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => $n->body === 'No meeting this week.');
        $this->asPupil()->get('/learn/clubs')->assertSee('No meeting this week.');
        $this->actingInSchool($this->leader, $this->school)->get("/clubs/{$club->id}/print")->assertOk()->assertSee($this->student->fullName());

        // The leader cannot edit or close the club; another teacher sees nothing.
        $this->actingInSchool($this->leader, $this->school)->put("/clubs/{$club->id}", ['name' => 'Y'])->assertForbidden();
        $this->actingInSchool($this->leader, $this->school)->post("/clubs/{$club->id}/close")->assertForbidden();
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($other, $this->school)->get('/clubs')->assertForbidden();
        $this->actingInSchool($other, $this->school)->get("/clubs/{$club->id}")->assertForbidden();
        $this->actingInSchool($other, $this->school)->post("/clubs/{$club->id}/notices", ['body' => 'x'])->assertForbidden();

        $member = ClubMember::withoutGlobalScopes()->sole();
        $this->actingInSchool($this->leader, $this->school)->delete("/clubs/{$club->id}/members/{$member->id}")->assertSessionHas('status', "{$this->student->fullName()} left Chess club.");
    }
}
