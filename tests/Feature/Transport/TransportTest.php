<?php

namespace Tests\Feature\Transport;

use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Transport\Models\BusNotice;
use App\Domains\Transport\Models\BusRider;
use App\Domains\Transport\Models\BusRoute;
use App\Domains\Transport\Models\BusStop;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class TransportTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private Section $section;

    private User $registrar;

    private Student $student;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->section = $this->section($this->school, $this->currentYear($this->school));
        $this->student = $this->enrolledStudent($this->school, $this->section);

        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function office()
    {
        return $this->actingInSchool($this->registrar, $this->school);
    }

    private function createRoute(array $data = []): BusRoute
    {
        $this->office()->post('/transport', $data + ['name' => 'Route 1 · Bole', 'vehicle' => 'AA 3-12345', 'driver_name' => 'Getachew', 'driver_phone' => '+251 911 555 111'])
            ->assertRedirect()->assertSessionHasNoErrors();

        return BusRoute::withoutGlobalScopes()->latest('id')->first();
    }

    public function test_routes_stops_and_riders(): void
    {
        $this->office()->get('/transport')->assertOk()->assertSee('No bus routes yet');
        $this->office()->post('/transport', ['name' => 'X', 'driver_phone' => 'call me'])->assertSessionHasErrors('driver_phone');
        $route = $this->createRoute(['seats' => 2]);

        $this->office()->post("/transport/{$route->id}/stops", ['name' => 'Bole Medhanialem', 'morning_time' => '07:05', 'afternoon_time' => '16:10'])->assertSessionHas('status', 'Stop added.');
        $this->office()->post("/transport/{$route->id}/stops", ['name' => 'Edna Mall', 'morning_time' => '7am'])->assertSessionHasErrors('morning_time');
        $this->office()->post("/transport/{$route->id}/stops", ['name' => 'Edna Mall', 'morning_time' => '07:15'])->assertSessionHasNoErrors();
        [$first, $second] = BusStop::withoutGlobalScopes()->orderBy('position')->get();
        $this->assertSame([1, 2], [$first->position, $second->position]);

        $this->office()->post("/transport/{$route->id}/riders", ['admission_number' => $this->student->admission_number, 'bus_stop_id' => $first->id])
            ->assertSessionHas('status', "{$this->student->fullName()} takes this bus now.");
        $this->office()->get("/transport/{$route->id}")->assertOk()->assertSee('Bole Medhanialem')->assertSee($this->student->fullName());
        $this->office()->get("/students/{$this->student->id}")->assertSee('Bus: Route 1 · Bole · Bole Medhanialem');
        $this->office()->get("/transport/{$route->id}/print")->assertOk()->assertSee($this->student->fullName())->assertSee('+251911000009');

        // The family sees the bus, with times and the driver's phone.
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")->assertSee(route('family.transport', $this->student), false);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/bus")->assertOk()
            ->assertSee('Route 1 · Bole')->assertSee('07:05')->assertSee('16:10')->assertSee('tel:+251911555111', false);
        $stranger = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($stranger, $this->school)->get("/family/{$this->student->id}/bus")->assertNotFound();

        // A stop from another route is refused; the bus fills up.
        $other = $this->createRoute(['name' => 'Route 2 · CMC']);
        $this->office()->post("/transport/{$other->id}/stops", ['name' => 'CMC']);
        $cmc = BusStop::withoutGlobalScopes()->where('name', 'CMC')->sole();
        $second = $this->enrolledStudent($this->school, $this->section);
        $third = $this->enrolledStudent($this->school, $this->section);
        $this->office()->post("/transport/{$route->id}/riders", ['admission_number' => $second->admission_number, 'bus_stop_id' => $cmc->id])->assertSessionHasErrors('bus_stop_id');
        $this->office()->post("/transport/{$route->id}/riders", ['admission_number' => $second->admission_number])->assertSessionHasNoErrors();
        $this->office()->post("/transport/{$route->id}/riders", ['admission_number' => $third->admission_number])->assertSessionHasErrors(['admission_number' => 'Every seat on this bus is taken.']);
        $this->office()->put("/transport/{$route->id}", ['name' => 'Route 1 · Bole', 'seats' => 1])->assertSessionHasErrors('seats');

        // Moving a student to another route keeps one route per student.
        $this->office()->post("/transport/{$other->id}/riders", ['admission_number' => $this->student->admission_number, 'bus_stop_id' => $cmc->id])
            ->assertSessionHas('status', "{$this->student->fullName()} moved here from Route 1 · Bole.");
        $this->assertSame($other->id, BusRider::withoutGlobalScopes()->where('student_id', $this->student->id)->sole()->bus_route_id);

        // Removing a stop leaves the riders without one; a route with riders cannot be deleted.
        $this->office()->delete("/transport/{$other->id}/stops/{$cmc->id}")->assertSessionHasNoErrors();
        $this->assertNull(BusRider::withoutGlobalScopes()->where('student_id', $this->student->id)->sole()->bus_stop_id);
        $this->office()->delete("/transport/{$other->id}")->assertSessionHasErrors('route');
        $rider = BusRider::withoutGlobalScopes()->where('student_id', $this->student->id)->sole();
        $this->office()->delete("/transport/{$other->id}/riders/{$rider->id}")->assertSessionHas('status', "{$this->student->fullName()} no longer takes this bus.");
        $this->office()->delete("/transport/{$other->id}")->assertRedirect('/transport');

        $third->update(['status' => StudentStatus::Withdrawn]);
        $this->office()->post("/transport/{$route->id}/riders", ['admission_number' => $third->admission_number])->assertSessionHasErrors('admission_number');
    }

    public function test_message_to_families_on_a_route(): void
    {
        Notification::fake();
        $route = $this->createRoute();
        $this->office()->post("/transport/{$route->id}/riders", ['admission_number' => $this->student->admission_number]);

        $this->office()->post("/transport/{$route->id}/notices", ['body' => 'The bus is 20 minutes late this morning.'])
            ->assertSessionHas('status', 'Message sent to the students and families on this route.');
        $this->assertSame(1, BusNotice::withoutGlobalScopes()->count());
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_TRANSPORT
            && str_ends_with($n->title, 'School bus: Route 1 · Bole') && $n->body === 'The bus is 20 minutes late this morning.');
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/bus")->assertSee('The bus is 20 minutes late this morning.');
    }

    public function test_only_transport_staff(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($teacher, $this->school)->get('/transport')->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->post('/transport', ['name' => 'x'])->assertForbidden();
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/bus")->assertOk()->assertSee('does not take a school bus');
    }
}
