<?php

namespace Tests\Feature\School;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\Actions\AddTimetableEntry;
use App\Models\User;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass(); // Thursday 2026-12-10 09:00

        $this->inSchoolDo(function () {
            foreach ([2, 3, 4] as $day) { // Tuesday, Wednesday, Thursday
                app(AddTimetableEntry::class)->handle($this->offering, $day, '10:00', '10:40', 'C3');
            }

            $assignment = fn (string $title, ?string $due, bool $late = true) => Assignment::create([
                'class_offering_id' => $this->offering->id, 'title' => $title, 'max_score' => 10,
                'status' => 'published', 'published_at' => now()->subWeek(), 'due_at' => $due, 'allow_late' => $late,
            ]);
            $assignment('Due tomorrow', '2026-12-11 17:00:00');
            $assignment('Due much later', '2026-12-30 17:00:00');
            $assignment('Overdue, late allowed', '2026-12-07 17:00:00');
            $assignment('Overdue, closed to late work', '2026-12-07 17:00:00', false);
            $handedIn = $assignment('Already handed in', '2026-12-11 17:00:00');
            AssignmentSubmission::create(['assignment_id' => $handedIn->id, 'student_id' => $this->student->id, 'attempt_number' => 1, 'submitted_at' => now()]);

            $quiz = fn (string $title) => Assessment::create([
                'class_offering_id' => $this->offering->id, 'term_id' => $this->term->id, 'title' => $title,
                'assessment_type' => 'quiz', 'delivery' => 'online', 'max_score' => 10, 'weight' => 5,
                'status' => 'scheduled', 'scheduled_at' => now()->subDay(), 'closes_at' => now()->addDays(2),
            ]);
            $quiz('Open quiz');
            $taken = $quiz('Quiz already taken');
            AssessmentAttempt::create(['assessment_id' => $taken->id, 'student_id' => $this->student->id, 'started_at' => now(), 'submitted_at' => now(), 'status' => 'submitted']);
        });
    }

    private function inSchoolDo(callable $callback): void
    {
        app(CurrentSchool::class)->run($this->school, $callback);
    }

    public function test_student_sees_todays_classes_and_what_is_due(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Today')
            ->assertSee('10:00–10:40')
            ->assertSee('Due soon')
            ->assertSeeInOrder(['Overdue, late allowed', 'Due tomorrow', 'Open quiz'])
            ->assertDontSee('Due much later')
            ->assertDontSee('Overdue, closed to late work')
            ->assertDontSee('Already handed in')
            ->assertDontSee('Quiz already taken');

        $token = $this->studentUser->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/student/agenda')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-10')
            ->assertJsonPath('data.periods.0.room', 'C3')
            ->assertJsonCount(3, 'data.due')
            ->assertJsonPath('data.due.0.overdue', true);
    }

    public function test_guardian_sees_work_only_with_academic_access(): void
    {
        $parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);
        $link = null;
        $this->inSchoolDo(function () use ($parent, &$link) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Father', 'phone' => '+251911000003']);
            $link->guardian->update(['user_id' => $parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });

        $this->actingInSchool($parent, $this->school)->get(route('family.show', $this->student))
            ->assertOk()->assertSee('10:00–10:40')->assertDontSee('Due soon')->assertDontSee('Due tomorrow');

        $this->inSchoolDo(fn () => StudentGuardian::whereKey($link->id)->update(['can_view_academic' => true]));

        $this->actingInSchool($parent, $this->school)->get(route('family.show', $this->student))
            ->assertOk()->assertSee('Due soon')->assertSee('Due tomorrow');

        $token = $parent->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/v1/children/{$this->student->id}/agenda")
            ->assertOk()->assertJsonCount(3, 'data.due');
        $this->withToken($token)->getJson("/api/v1/children/{$this->classmate->id}/agenda")->assertNotFound();
    }

    public function test_teacher_sees_marking_and_missing_registers(): void
    {
        // Tuesday was a holiday, so no register is expected then.
        $this->inSchoolDo(fn () => SchoolEvent::create(['title' => 'Holiday', 'category' => 'holiday', 'starts_on' => '2026-12-08', 'ends_on' => '2026-12-08']));

        $this->actingInSchool($this->teacher, $this->school)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('To do')
            ->assertSee('Register missing')
            ->assertSee(route('school.classes.attendance', [$this->offering, 'date' => '2026-12-09']), false)
            ->assertDontSee(route('school.classes.attendance', [$this->offering, 'date' => '2026-12-08']), false)
            ->assertSee('1 to grade')
            ->assertSee('1 quiz to mark');

        // The other teacher has none of this.
        $this->actingInSchool($this->otherTeacher, $this->school)->get(route('dashboard'))
            ->assertOk()->assertDontSee('To do');
    }
}
