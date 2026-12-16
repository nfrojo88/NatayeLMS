<?php

namespace Tests\Feature\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Access\SystemRoles;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class ClassDiaryTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private ClassOffering $maths;

    private ClassOffering $otherClass;

    private User $studentUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 15:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->maths = $this->offering($this->school, $section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->otherClass = $this->offering($this->school, $this->section($this->school, $year, 2), $this->subject($this->school, 'English', 'ENG'));
        $this->studentUser = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $section, $this->studentUser);
    }

    private function write(array $data = [], ?User $as = null, ?ClassOffering $offering = null)
    {
        $offering ??= $this->maths;

        return $this->actingInSchool($as ?? $this->teacher, $this->school)->post("/classes/{$offering->id}/diary", $data + [
            'entry_date' => '2026-12-10', 'topic' => 'Adding numbers to 20', 'homework' => 'Page 12, questions 1 to 5',
        ]);
    }

    private function entry(ClassOffering $offering, string $date, string $topic): void
    {
        app(CurrentSchool::class)->run($this->school, fn () => ClassDiaryEntry::create(['class_offering_id' => $offering->id, 'entry_date' => $date, 'topic' => $topic]));
    }

    private function parent(bool $academic): User
    {
        $user = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () use ($user, $academic) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Father', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $user->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => $academic]);
        });

        return $user;
    }

    public function test_the_class_teacher_writes_one_entry_a_day_within_the_allowed_days(): void
    {
        $this->write()->assertRedirect(route('school.classes.diary', $this->maths))->assertSessionHasNoErrors();
        // Saving the same day changes the entry.
        $this->write(['topic' => 'Adding numbers to 20, with pictures', 'homework' => ''])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $entry = ClassDiaryEntry::sole();
        $this->assertSame('Adding numbers to 20, with pictures', $entry->topic);
        $this->assertNull($entry->homework);
        $this->assertSame($this->membershipOf($this->teacher, $this->school)->id, $entry->written_by_membership_id);

        $this->write(['entry_date' => '2026-12-11'])->assertSessionHasErrors('entry_date');
        $this->write(['entry_date' => '2026-11-01'])->assertSessionHasErrors('entry_date');
        $this->write(['entry_date' => '2026-11-20'])->assertSessionHasNoErrors();

        // Another teacher can neither write nor read a class that is not theirs.
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->write([], $other)->assertForbidden();
        $this->actingInSchool($other, $this->school)->get("/classes/{$this->maths->id}/diary")->assertForbidden();

        // The class page shows the latest entries; the academic director can read the diary.
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->maths->id}")->assertSee('Adding numbers to 20, with pictures');
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR), $this->school)
            ->get("/classes/{$this->maths->id}/diary")->assertOk()->assertSee('Adding numbers to 20, with pictures');

        $this->actingInSchool($this->teacher, $this->school)->delete("/classes/{$this->maths->id}/diary/{$entry->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($entry);
    }

    public function test_students_read_the_last_two_weeks_of_their_own_classes(): void
    {
        $this->write();
        $this->entry($this->maths, '2026-11-20', 'Too long ago');
        $this->entry($this->otherClass, '2026-12-09', 'Another section');

        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/diary')
            ->assertOk()
            ->assertSee('Adding numbers to 20')
            ->assertSee('Page 12, questions 1 to 5')
            ->assertDontSee('Too long ago')
            ->assertDontSee('Another section');

        Sanctum::actingAs($this->studentUser);
        $this->getJson('/api/v1/student/diary', ['X-School-Id' => $this->school->id])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.topic', 'Adding numbers to 20')
            ->assertJsonPath('data.0.homework', 'Page 12, questions 1 to 5')
            ->assertJsonPath('data.0.date', '2026-12-10');

        $this->actingInSchool($this->teacher, $this->school)->get('/learn/diary')->assertForbidden();
    }

    public function test_guardians_need_academic_access(): void
    {
        $this->write();
        $parent = $this->parent(academic: true);

        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}/diary")->assertOk()->assertSee('Adding numbers to 20');
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}")->assertSee(route('family.diary', $this->student), false);
        Sanctum::actingAs($parent);
        $this->getJson("/api/v1/children/{$this->student->id}/diary", ['X-School-Id' => $this->school->id])->assertOk()->assertJsonCount(1, 'data');

        app(CurrentSchool::class)->run($this->school, fn () => StudentGuardian::query()->update(['can_view_academic' => false]));
        $this->actingInSchool($parent, $this->school)->get("/family/{$this->student->id}/diary")->assertForbidden();
        $this->getJson("/api/v1/children/{$this->student->id}/diary", ['X-School-Id' => $this->school->id])->assertForbidden();
    }
}
