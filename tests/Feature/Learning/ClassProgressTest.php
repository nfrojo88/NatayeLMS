<?php

namespace Tests\Feature\Learning;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Access\SystemRoles;
use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Lesson;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class ClassProgressTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private ClassOffering $offering;

    private Course $course;

    private User $abelUser;

    private Student $abel;

    private Student $hana;

    /** @var list<Lesson> */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->offering = $this->offering($this->school, $section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);

        $this->abelUser = User::factory()->create();
        $this->abel = $this->enrolledStudent($this->school, $section, $this->abelUser);
        $this->hana = $this->enrolledStudent($this->school, $section);

        app(CurrentSchool::class)->run($this->school, function () {
            $this->course = app(CreateCourseForOffering::class)->handle($this->offering)->course;
            $this->course->update(['status' => 'published', 'title' => 'Maths online']);
            $unit = $this->course->modules()->create(['title' => 'Unit 1', 'sequence' => 1, 'is_published' => true]);
            $this->lessons = [
                $unit->lessons()->create(['title' => 'Counting to 10', 'sequence' => 1, 'is_published' => true, 'published_at' => now()]),
                $unit->lessons()->create(['title' => 'Counting to 20', 'sequence' => 2, 'is_published' => true, 'published_at' => now()]),
                $unit->lessons()->create(['title' => 'Draft lesson', 'sequence' => 3, 'is_published' => false]),
            ];
        });
    }

    private function study(int $lesson, bool $finish): void
    {
        $this->actingInSchool($this->abelUser, $this->school)->get("/learn/lessons/{$this->lessons[$lesson]->id}")->assertOk();
        if ($finish) {
            $this->actingInSchool($this->abelUser, $this->school)->post("/learn/lessons/{$this->lessons[$lesson]->id}/complete");
        }
    }

    public function test_the_teacher_sees_each_students_progress_on_published_lessons(): void
    {
        $this->study(0, finish: true);
        $this->study(1, finish: false);

        $response = $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->offering->id}/progress")
            ->assertOk()
            ->assertSee('Counting to 20')
            ->assertDontSee('Draft lesson');

        $rows = $response->viewData('rows')->keyBy(fn ($r) => $r['student']->id);
        $this->assertSame(50, $rows[$this->abel->id]['percent']);
        $this->assertSame(1, $rows[$this->abel->id]['started']);
        $this->assertNotNull($rows[$this->abel->id]['last']);
        $this->assertSame(0, $rows[$this->hana->id]['percent']);
        $this->assertSame(1, $response->viewData('perLesson')[$this->lessons[0]->id]);

        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->offering->id}")
            ->assertSee(route('school.classes.progress', $this->offering), false);
    }

    public function test_only_the_classes_teachers_and_course_managers_see_it(): void
    {
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::TEACHER), $this->school)
            ->get("/classes/{$this->offering->id}/progress")->assertForbidden();
        $this->actingInSchool($this->abelUser, $this->school)
            ->get("/classes/{$this->offering->id}/progress")->assertForbidden();
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR), $this->school)
            ->get("/classes/{$this->offering->id}/progress")->assertOk();
    }

    public function test_parents_with_academic_access_see_their_childs_course_progress(): void
    {
        $this->study(0, finish: true);

        $parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $link = app(CurrentSchool::class)->run($this->school, function () use ($parent) {
            $link = app(LinkGuardian::class)->handle($this->abel, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000002']);
            $link->guardian->update(['user_id' => $parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => true]);

            return $link;
        });

        $this->actingInSchool($parent, $this->school)->get("/family/{$this->abel->id}")
            ->assertOk()
            ->assertSee('Maths online')
            ->assertSee('1 of 2 lessons')
            ->assertSee('Next: Counting to 20');

        // Without academic access, coursework is not shown.
        app(CurrentSchool::class)->run($this->school, fn () => $link->update(['can_view_academic' => false]));
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->abel->id}")
            ->assertOk()
            ->assertDontSee('Maths online');
    }
}
