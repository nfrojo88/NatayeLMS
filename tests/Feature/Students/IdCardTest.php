<?php

namespace Tests\Feature\Students;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\IdCards;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class IdCardTest extends TestCase
{
    use BuildsAcademics;

    public function test_registrars_print_id_cards_for_a_section_or_a_student(): void
    {
        $school = School::factory()->create(['phone' => '+251 11 555 0101']);
        $year = $this->currentYear($school);
        $section = $this->section($school, $year);
        $abel = $this->enrolledStudent($school, $section);
        $hana = $this->enrolledStudent($school, $section);
        $other = $this->section($school, $year, 1, 'B');
        $elsewhere = $this->enrolledStudent($school, $other);

        app(CurrentSchool::class)->run($school, function () use ($abel) {
            $link = app(LinkGuardian::class)->handle($abel, ['full_name' => 'Mother of Abel', 'relationship' => 'Mother', 'phone' => '+251911222333']);
            $link->update(['verified_at' => now()]);
        });

        $registrar = $this->memberOf($school, SystemRoles::REGISTRAR);
        $url = "/students/id-cards/{$section->id}";

        $this->actingInSchool($registrar, $school)->get("/academics/sections/{$section->id}")->assertSee($url);
        $this->actingInSchool($registrar, $school)->get($url)->assertOk()
            ->assertSee('2 cards')->assertSee($abel->fullName())->assertSee($hana->fullName())
            ->assertDontSee($elsewhere->fullName())
            ->assertSee($abel->admission_number)->assertSee('Grade 1 A')->assertSee('2026/27')
            ->assertSee('Valid until Jul 15, 2027')->assertSee('+251 11 555 0101')
            ->assertSee('<svg', false)
            // Parent phones only when asked.
            ->assertDontSee('+251911222333');
        $this->actingInSchool($registrar, $school)->get($url.'?contacts=1')->assertOk()->assertSee('+251911222333');

        $this->actingInSchool($registrar, $school)->get("/students/{$abel->id}/id-card")->assertOk()
            ->assertSee('1 card')->assertSee($abel->fullName())->assertDontSee($hana->fullName());

        // The QR code holds only the school code and admission number.
        $this->assertSame("NATAYE:{$school->code}:{$abel->admission_number}", IdCards::code($school, $abel));

        $this->actingInSchool($this->memberOf($school, SystemRoles::TEACHER), $school)->get($url)->assertForbidden();
        $this->actingInSchool(User::factory()->create(), $school)->get($url)->assertForbidden();
    }
}
