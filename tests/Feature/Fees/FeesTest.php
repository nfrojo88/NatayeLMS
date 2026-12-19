<?php

namespace Tests\Feature\Fees;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Fees\Models\FeeBill;
use App\Domains\Fees\Models\FeeCharge;
use App\Domains\Fees\Models\FeePayment;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class FeesTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private AcademicYear $year;

    private Section $grade1;

    private Section $grade2;

    private User $accountant;

    private Student $abel;

    private Student $sara;

    private Student $other;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow('2026-10-10 10:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->accountant = $this->memberOf($this->school, SystemRoles::ACCOUNTANT);
        $this->year = $this->currentYear($this->school);
        $this->grade1 = $this->section($this->school, $this->year, 1);
        $this->grade2 = $this->section($this->school, $this->year, 2);
        $this->abel = $this->enrolledStudent($this->school, $this->grade1);
        $this->sara = $this->enrolledStudent($this->school, $this->grade1);
        $this->other = $this->enrolledStudent($this->school, $this->grade2);

        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->abel, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    private function office()
    {
        return $this->actingInSchool($this->accountant, $this->school);
    }

    private function charge(array $data = []): FeeCharge
    {
        $this->office()->post('/fees/charges', $data + [
            'academic_year_id' => $this->year->id,
            'grade_id' => $this->grade1->grade_id,
            'name' => 'Tuition · Term 1',
            'amount_birr' => 3000,
            'due_on' => '2026-10-20',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return FeeCharge::withoutGlobalScopes()->latest('id')->first();
    }

    private function pay(Student $student, array $data = [])
    {
        return $this->office()->post("/fees/students/{$student->id}/payments", $data + [
            'amount_birr' => 1000, 'method' => 'cash', 'paid_on' => '2026-10-10',
        ]);
    }

    public function test_charging_a_grade_bills_its_students_and_tells_families(): void
    {
        Notification::fake();
        $this->office()->get('/fees')->assertOk()->assertSee('No fees yet');

        $charge = $this->charge();
        $this->assertSame([$this->abel->id, $this->sara->id], FeeBill::withoutGlobalScopes()->where('fee_charge_id', $charge->id)->orderBy('student_id')->pluck('student_id')->all());
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => str_contains($n->title, 'New school fee: Tuition · Term 1'));

        // A charge for every grade bills all three.
        $all = $this->charge(['grade_id' => null, 'name' => 'Registration', 'amount_birr' => 500]);
        $this->assertSame(3, FeeBill::withoutGlobalScopes()->where('fee_charge_id', $all->id)->count());

        // A student who joins later is billed on request, once.
        $late = $this->enrolledStudent($this->school, $this->grade1);
        $this->office()->get("/fees/charges/{$charge->id}")->assertOk()->assertSee('1 student joined after this fee was made');
        $this->office()->post("/fees/charges/{$charge->id}/bill-new")->assertSessionHas('status', '1 more student billed.');
        $this->office()->post("/fees/charges/{$charge->id}/bill-new")->assertSessionHas('status', 'Every student is billed already.');
        $this->assertTrue(FeeBill::withoutGlobalScopes()->where('fee_charge_id', $charge->id)->where('student_id', $late->id)->exists());

        $this->office()->post('/fees/charges', ['academic_year_id' => $this->year->id, 'name' => 'Typo', 'amount_birr' => 99_000_000, 'due_on' => '2026-11-01'])
            ->assertSessionHasErrors('amount_birr');
    }

    public function test_payments_receipts_balances_and_cancelling(): void
    {
        $tuition = $this->charge();
        $books = $this->charge(['name' => 'Books', 'amount_birr' => 800, 'due_on' => '2026-10-01']);

        // Payments pay the bill that fell due first: books (800) then tuition.
        $this->pay($this->abel, ['amount_birr' => 1000])->assertRedirect("/fees/students/{$this->abel->id}")->assertSessionHas('status', 'Payment recorded. Receipt R-000001.');
        $this->pay($this->abel, ['amount_birr' => 500, 'method' => 'telebirr'])->assertSessionHasErrors('reference');
        $this->pay($this->abel, ['amount_birr' => 500, 'method' => 'telebirr', 'reference' => 'TB123'])->assertSessionHasNoErrors();
        $this->pay($this->abel, ['paid_on' => '2026-10-11'])->assertSessionHasErrors('paid_on');

        $page = $this->office()->get("/fees/students/{$this->abel->id}")->assertOk();
        $page->assertSeeText('2,300 Birr')   // still owed: 3,800 - 1,500
            ->assertSeeText('R-000002');

        $payment = FeePayment::withoutGlobalScopes()->where('receipt_number', 1)->first();
        $this->office()->get("/fees/receipts/{$payment->id}")->assertOk()->assertSeeText('Receipt R-000001')->assertSeeText('1,000 Birr')->assertSeeText('2,300 Birr');

        // A discount lowers what is owed and needs a reason.
        $bill = FeeBill::withoutGlobalScopes()->where('fee_charge_id', $tuition->id)->where('student_id', $this->abel->id)->first();
        $this->office()->put("/fees/bills/{$bill->id}/discount", ['discount_birr' => 300])->assertSessionHasErrors('discount_reason');
        $this->office()->put("/fees/bills/{$bill->id}/discount", ['discount_birr' => 3001, 'discount_reason' => 'x'])->assertSessionHasErrors('discount_birr');
        $this->office()->put("/fees/bills/{$bill->id}/discount", ['discount_birr' => 300, 'discount_reason' => 'Sibling discount'])->assertSessionHasNoErrors();

        // Cancelling a receipt takes it out of what was paid.
        $this->office()->post("/fees/receipts/{$payment->id}/void", ['void_reason' => 'Entered twice'])->assertSessionHasNoErrors();
        $this->assertNotNull($payment->fresh()->voided_at);
        $this->office()->get("/fees/students/{$this->abel->id}")->assertSeeText('3,000 Birr')->assertSeeText('Entered twice');

        // Books are overdue (due Oct 1): 800 - 500 paid = 300.
        $this->office()->get('/fees/owing?overdue=1')->assertOk()->assertSeeText($this->abel->fullName())->assertSeeText('300 Birr');

        // A fee that someone paid towards cannot be deleted.
        $this->office()->delete("/fees/charges/{$books->id}")->assertSessionHasErrors('charge');
        $empty = $this->charge(['grade_id' => $this->grade2->grade_id, 'name' => 'Trip']);
        $this->office()->delete("/fees/charges/{$empty->id}")->assertRedirect('/fees');

        $this->office()->get('/fees/payments?day=2026-10-10')->assertOk()->assertSeeText('R-000002')->assertSeeText('Telebirr');
        $this->office()->get('/fees/payments?day=2026-10-10&print=1')->assertOk()->assertSeeText('500');
    }

    public function test_reminders_at_most_once_a_week(): void
    {
        $this->charge(['due_on' => '2026-10-01']);
        Notification::fake();

        $ids = [$this->abel->id, $this->sara->id];
        $this->office()->post('/fees/remind', ['student_ids' => $ids])->assertSessionHas('status', '1 family reminded.');
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => $n->title === "{$this->abel->first_name}: School fees overdue" && str_contains($n->body, '3,000 Birr'));

        $this->office()->post('/fees/remind', ['student_ids' => $ids])->assertSessionHas('status', fn ($s) => str_starts_with($s, 'No families were reminded'));
        Date::setTestNow('2026-10-18 10:00:00');
        $this->office()->post('/fees/remind', ['student_ids' => $ids])->assertSessionHas('status', '1 family reminded.');
    }

    public function test_access_parents_and_api(): void
    {
        $this->charge();
        $this->pay($this->abel, ['amount_birr' => 1200, 'method' => 'bank', 'reference' => 'CBE-55']);
        $payment = FeePayment::withoutGlobalScopes()->first();

        // Teachers and the registrar do not handle money.
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($teacher, $this->school)->get('/fees')->assertForbidden();
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get("/fees/students/{$this->abel->id}")->assertForbidden();

        // The parent sees their own child's fees and receipts, not others'.
        $parent = $this->actingInSchool($this->parent, $this->school);
        $parent->get("/family/{$this->abel->id}/fees")->assertOk()->assertSeeText('1,800 Birr')->assertSeeText('R-000001');
        $parent->get("/family/{$this->abel->id}/fees/receipts/{$payment->id}")->assertOk()->assertSeeText('CBE-55');
        $parent->get("/family/{$this->sara->id}/fees")->assertNotFound();

        $this->actingInSchool($this->accountant, $this->school)->post("/fees/receipts/{$payment->id}/void", ['void_reason' => 'Bounced']);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->abel->id}/fees/receipts/{$payment->id}")->assertNotFound();

        // Families see how to pay.
        $this->actingInSchool($this->accountant, $this->school)->put('/fees/instructions', ['fees_instructions' => 'CBE account 1000123456'])->assertSessionHasNoErrors();

        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $token = $this->parent->createToken('phone')->plainTextToken;
        $json = $this->withHeaders(['Authorization' => "Bearer {$token}", 'X-School-Id' => (string) $this->school->id])
            ->getJson("/api/v1/children/{$this->abel->id}/fees")->assertOk();
        $json->assertJsonPath('balance', 3000)->assertJsonPath('how_to_pay', 'CBE account 1000123456')
            ->assertJsonPath('bills.0.status', 'unpaid')->assertJsonCount(0, 'payments');
        $this->withHeaders(['Authorization' => "Bearer {$token}", 'X-School-Id' => (string) $this->school->id])
            ->getJson("/api/v1/children/{$this->sara->id}/fees")->assertNotFound();
    }
}
