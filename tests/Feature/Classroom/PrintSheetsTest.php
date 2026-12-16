<?php

namespace Tests\Feature\Classroom;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\Actions\AddTimetableEntry;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class PrintSheetsTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        $this->student->update(['first_name' => 'Abel', 'last_name' => 'Tesfaye', 'admission_number' => 'NT-001']);
    }

    private function inSchoolRun(callable $callback): mixed
    {
        return app(CurrentSchool::class)->run($this->school, $callback);
    }

    public function test_register_lists_the_class_days_of_the_month_without_holidays(): void
    {
        $this->inSchoolRun(function () {
            app(AddTimetableEntry::class)->handle($this->offering, 1, '08:00', '08:40', 'B12');
            app(AddTimetableEntry::class)->handle($this->offering, 4, '09:00', '09:40', 'B12');
            SchoolEvent::create(['title' => 'Christmas', 'category' => 'holiday', 'starts_on' => '2026-12-24', 'ends_on' => '2026-12-25']);
        });

        $response = $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.print.register', $this->offering))
            ->assertOk()
            ->assertSee(__('Attendance register'))
            ->assertSee('Abel Tesfaye')
            ->assertSee('NT-001')
            ->assertSee('data-print', false);

        // December 2026: Mondays and Thursdays, without Thursday the 24th.
        $this->assertSame(['3', '7', '10', '14', '17', '21', '28', '31'], $response->viewData('days')->map->format('j')->all());

        // Another month, chosen by the teacher.
        $january = $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.print.register', [$this->offering, 'month' => '2027-01']))->assertOk();
        $this->assertSame('2027-01-04', $january->viewData('days')->first()->toDateString());

        $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.print.register', [$this->offering, 'month' => '12/2026']))->assertSessionHasErrors('month');
    }

    public function test_without_a_timetable_the_register_uses_weekdays_inside_the_academic_year(): void
    {
        $response = $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.print.register', [$this->offering, 'month' => '2026-08']))->assertOk();

        // The year starts on 1 September: no days in August.
        $this->assertTrue($response->viewData('days')->isEmpty());
        $response->assertSee(__('This class has no school days in this month (outside the academic year, or only holidays and closures).'));

        $september = $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.print.register', [$this->offering, 'month' => '2026-09']));
        $this->assertCount(22, $september->viewData('days'));
        $this->assertTrue($september->viewData('days')->every(fn ($day) => $day->isWeekday()));
    }

    public function test_only_the_class_teacher_and_attendance_overseers_print_the_register(): void
    {
        $this->actingInSchool($this->otherTeacher, $this->school)
            ->get(route('school.classes.print.register', $this->offering))->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)
            ->get(route('school.classes.print.register', $this->offering))->assertForbidden();
        $this->actingInSchool($this->admin, $this->school)
            ->get(route('school.classes.print.register', $this->offering))->assertOk();
    }

    public function test_class_list_shows_guardian_phones_only_to_guardian_managers(): void
    {
        $this->inSchoolRun(function () {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Meron Tesfaye', 'relationship' => 'Mother', 'phone' => '+251911223344']);
            StudentGuardian::whereKey($link->id)->update(['verified_at' => now()]);
            app(LinkGuardian::class)->handle($this->classmate, ['full_name' => 'Unverified Uncle', 'relationship' => 'Uncle', 'phone' => '+251900000000']);
        });
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $url = route('school.academics.sections.print', $this->section);

        $this->actingInSchool($registrar, $this->school)->get($url)->assertOk()
            ->assertSee(__('Class list'))
            ->assertSee('Abel Tesfaye')
            ->assertSee('Meron Tesfaye')
            ->assertSee('+251911223344')
            // Only verified guardians are printed.
            ->assertDontSee('Unverified Uncle');

        $this->actingInSchool($this->teacher, $this->school)->get($url)->assertOk()
            ->assertSee('Abel Tesfaye')
            ->assertDontSee('+251911223344')
            ->assertDontSee('Meron Tesfaye');

        $this->actingInSchool($this->studentUser, $this->school)->get($url)->assertForbidden();
    }

    public function test_mark_sheet_for_the_class_teacher_only(): void
    {
        $exam = $this->inSchoolRun(fn () => Assessment::create([
            'class_offering_id' => $this->offering->id, 'term_id' => $this->term->id, 'title' => 'Mid-term exam',
            'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 40, 'weight' => 30, 'status' => 'scheduled',
        ]));

        $this->actingInSchool($this->teacher, $this->school)->get(route('school.assessments.print', $exam))->assertOk()
            ->assertSee(__('Mark sheet'))
            ->assertSee('Mid-term exam')
            ->assertSee(__('Out of :max', ['max' => '40']))
            ->assertSee('Abel Tesfaye');

        $this->actingInSchool($this->otherTeacher, $this->school)->get(route('school.assessments.print', $exam))->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get(route('school.assessments.print', $exam))->assertForbidden();

        // The exam page links to it.
        $this->actingInSchool($this->teacher, $this->school)->get(route('school.assessments.show', $exam))
            ->assertSee(route('school.assessments.print', $exam), false);
    }

    public function test_sheets_print_in_amharic(): void
    {
        $this->teacher->forceFill(['locale' => 'am'])->save();

        $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.print.register', $this->offering))
            ->assertOk()
            ->assertSee('<html lang="am">', false)
            ->assertSee('የመገኘት መዝገብ');
    }
}
