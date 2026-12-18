<?php

namespace Tests\Feature\Visitors;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\Models\School;
use App\Domains\Visitors\Models\Visitor;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class VisitorLogTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $registrar;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 06:30:00'); // 09:30 in Addis Ababa
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->teacher->update(['name' => 'Almaz Teacher']);
    }

    private function desk()
    {
        return $this->actingInSchool($this->registrar, $this->school);
    }

    private function signIn(array $data = [])
    {
        return $this->desk()->post('/visitors', $data + ['full_name' => 'Kebede Inspector', 'organisation' => 'Education Bureau', 'purpose' => 'official', 'badge' => 'V1', 'id_checked' => '1']);
    }

    public function test_sign_in_tell_host_and_sign_out(): void
    {
        Notification::fake();
        $this->desk()->get('/visitors')->assertOk()->assertSee('No visitors on site.')->assertSee('Almaz Teacher');

        $this->signIn(['host_membership_id' => $this->membershipOf($this->teacher, $this->school)->id])
            ->assertSessionHas('status', 'Kebede Inspector signed in. Almaz Teacher has been told.');
        Notification::assertSentTo($this->teacher, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_VISITOR
            && $n->body === 'Kebede Inspector (Education Bureau) is here to see you. Reason: Official visit or inspection.');

        // The same badge cannot go to a second person on site; a parent is not a host.
        $this->signIn(['full_name' => 'Someone Else'])->assertSessionHasErrors('badge');
        $parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->signIn(['badge' => 'V2', 'host_membership_id' => $this->membershipOf($parent, $this->school)->id])->assertSessionHasErrors('host_membership_id');
        $this->signIn(['full_name' => 'Delivery Driver', 'organisation' => null, 'purpose' => 'delivery', 'badge' => null, 'id_checked' => null, 'visiting' => 'Kitchen'])
            ->assertSessionHas('status', 'Delivery Driver signed in.');

        $this->desk()->get('/visitors')->assertSee('On site now (2)')->assertSee('Badge V1')->assertSee('to see Almaz Teacher')
            ->assertSee('to see Kitchen')->assertSee('ID not checked')->assertSee('since 09:30');

        $first = Visitor::withoutGlobalScopes()->where('full_name', 'Kebede Inspector')->sole();
        $this->travel(45)->minutes();
        $this->desk()->post("/visitors/{$first->id}/sign-out")->assertSessionHas('status', 'Kebede Inspector signed out.');
        $this->assertNotNull($first->fresh()->signed_out_at);
        // The badge is free again.
        $this->signIn(['full_name' => 'Next Visitor', 'purpose' => 'meeting'])->assertSessionHasNoErrors();

        $this->desk()->post('/visitors/sign-out-all')->assertSessionHas('status', '2 visitors signed out.');
        $this->desk()->get('/visitors/print?date=2026-12-10')->assertOk()->assertSee('Kebede Inspector')->assertSee('09:30')->assertSee('10:15');
        $this->desk()->get('/visitors?date=2026-12-09')->assertSee('No visitors on this day.');
    }

    public function test_only_reception_staff(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/visitors')->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->post('/visitors', ['full_name' => 'x', 'purpose' => 'other'])->assertForbidden();
        $this->signIn(['phone' => 'not a phone'])->assertSessionHasErrors('phone');
        $this->signIn(['purpose' => 'party'])->assertSessionHasErrors('purpose');
    }
}
