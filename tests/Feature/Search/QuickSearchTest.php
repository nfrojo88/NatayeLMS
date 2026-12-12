<?php

namespace Tests\Feature\Search;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class QuickSearchTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
    }

    private function student(School $school, array $data): Student
    {
        return app(CurrentSchool::class)->run($school, fn () => Student::factory()->create($data));
    }

    private function guardian(School $school, array $data): Guardian
    {
        return app(CurrentSchool::class)->run($school, fn () => Guardian::create($data));
    }

    public function test_admin_finds_people_and_sections_by_name_number_and_phone(): void
    {
        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $section = $this->section($this->school, $this->currentYear($this->school), 3, 'B');
        $abel = $this->enrolledStudent($this->school, $section);
        $abel->update(['first_name' => 'Abel', 'last_name' => 'Tesfaye', 'admission_number' => 'NT-7781']);
        $guardian = $this->guardian($this->school, ['full_name' => 'Meron Tesfaye', 'phone' => '+251911223344']);
        $this->memberOf($this->school, SystemRoles::TEACHER, User::factory()->create(['name' => 'Selam Tesfaye']));

        $this->actingInSchool($admin, $this->school)->get('/search?q=Tesfaye')
            ->assertOk()
            ->assertSee('Abel Tesfaye')
            ->assertSee('NT-7781')
            ->assertSee('Meron Tesfaye')
            ->assertSee('Selam Tesfaye')
            ->assertSee(route('school.students.show', $abel), false)
            ->assertSee(route('school.guardians.show', $guardian), false);

        // Full name, admission number and phone all match.
        $this->actingInSchool($admin, $this->school)->get('/search?q=Abel+Tesf')->assertSee('Abel Tesfaye');
        $this->actingInSchool($admin, $this->school)->get('/search?q=7781')->assertSee('Abel Tesfaye');
        $this->actingInSchool($admin, $this->school)->get('/search?q=223344')->assertSee('Meron Tesfaye');

        // "Grade 3 B" finds the section.
        $this->actingInSchool($admin, $this->school)->get('/search?q='.urlencode($section->load('grade')->label()))
            ->assertSee(route('school.academics.sections.show', $section), false);
    }

    public function test_results_never_cross_schools(): void
    {
        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $other = School::factory()->create();
        $this->student($other, ['first_name' => 'Hidden', 'last_name' => 'Pupil']);
        $this->guardian($other, ['full_name' => 'Hidden Parent']);
        $this->memberOf($other, SystemRoles::TEACHER, User::factory()->create(['name' => 'Hidden Teacher']));

        $this->actingInSchool($admin, $this->school)->get('/search?q=Hidden')
            ->assertOk()
            ->assertDontSee('Hidden Pupil')
            ->assertDontSee('Hidden Parent')
            ->assertDontSee('Hidden Teacher')
            ->assertSee(__('Nothing found for “:term”', ['term' => 'Hidden']));
    }

    public function test_teacher_sees_only_their_classes_and_no_student_records(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $membership = app(CurrentSchool::class)->run($this->school, fn () => SchoolMembership::where('user_id', $teacher->id)->firstOrFail());
        $section = $this->section($this->school, $this->currentYear($this->school));
        $mine = $this->offering($this->school, $section, $this->subject($this->school, 'Mathematics', 'MATH'), $membership->id);
        $theirs = $this->offering($this->school, $section, $this->subject($this->school, 'Music', 'MUS'));
        $this->student($this->school, ['first_name' => 'Musa', 'last_name' => 'Ali']);

        $response = $this->actingInSchool($teacher, $this->school)->get('/search?q=M')->assertOk();
        $response->assertSee(__('Type at least 2 characters'));

        $this->actingInSchool($teacher, $this->school)->get('/search?q=Mathematics')
            ->assertSee(route('school.classes.show', $mine), false);
        $this->actingInSchool($teacher, $this->school)->get('/search?q=Mus')
            ->assertDontSee(route('school.classes.show', $theirs), false)
            ->assertDontSee('Musa Ali');
    }

    public function test_registrar_staff_results_link_to_the_list_not_the_editor(): void
    {
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->memberOf($this->school, SystemRoles::TEACHER, User::factory()->create(['name' => 'Dawit Bekele']));

        $this->actingInSchool($registrar, $this->school)->get('/search?q=Dawit')
            ->assertSee('Dawit Bekele')
            ->assertSee(route('school.staff.index'), false)
            ->assertDontSee('/staff/'.SchoolMembership::whereHas('user', fn ($q) => $q->where('name', 'Dawit Bekele'))->value('id').'/edit', false);
    }

    public function test_students_and_parents_cannot_search_and_see_no_box(): void
    {
        $student = User::factory()->create();
        $section = $this->section($this->school, $this->currentYear($this->school));
        $this->enrolledStudent($this->school, $section, $student);
        $parent = $this->memberOf($this->school, SystemRoles::PARENT);

        foreach ([$student, $parent] as $user) {
            $this->actingInSchool($user, $this->school)->get('/search?q=ab')->assertForbidden();
            $this->actingInSchool($user, $this->school)->get('/dashboard')->assertOk()->assertDontSee('data-search-input', false);
        }

        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($admin, $this->school)->get('/dashboard')->assertSee('data-search-input', false);
    }

    public function test_like_wildcards_are_matched_literally(): void
    {
        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->student($this->school, ['first_name' => 'Liya', 'last_name' => 'Haile']);

        $this->actingInSchool($admin, $this->school)->get('/search?q=%25%25')
            ->assertOk()
            ->assertDontSee('Liya Haile');
        $this->actingInSchool($admin, $this->school)->get('/search?q='.str_repeat('a', 101))->assertSessionHasErrors('q');
    }
}
