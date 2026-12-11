<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Exceptions\CrossSchoolWrite;
use App\Domains\Tenancy\Exceptions\MissingSchoolContext;
use App\Domains\Tenancy\Models\Campus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Tests\TestCase;

class SchoolScopeTest extends TestCase
{
    public function test_queries_only_return_records_of_the_current_school(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        SchoolMembership::factory()->count(2)->create(['school_id' => $schoolA->id]);
        SchoolMembership::factory()->count(3)->create(['school_id' => $schoolB->id]);

        $this->inSchool($schoolA);
        $this->assertSame(2, SchoolMembership::count());
        $this->assertTrue(SchoolMembership::all()->every(fn ($m) => $m->school_id === $schoolA->id));

        $this->inSchool($schoolB);
        $this->assertSame(3, SchoolMembership::count());
    }

    public function test_reading_school_data_without_a_current_school_fails_closed(): void
    {
        SchoolMembership::factory()->create();

        $this->expectException(MissingSchoolContext::class);

        SchoolMembership::count();
    }

    public function test_school_id_is_filled_from_the_current_school_on_create(): void
    {
        $school = School::factory()->create();
        $this->inSchool($school);

        $campus = Campus::create(['name' => 'Main', 'code' => 'MAIN']);

        $this->assertSame($school->id, $campus->school_id);
    }

    public function test_creating_without_a_current_school_or_school_id_fails(): void
    {
        $this->expectException(MissingSchoolContext::class);

        Campus::create(['name' => 'Main', 'code' => 'MAIN']);
    }

    public function test_writing_another_schools_record_is_refused(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $this->inSchool($schoolA);

        $this->expectException(CrossSchoolWrite::class);

        Campus::create(['school_id' => $schoolB->id, 'name' => 'Other', 'code' => 'OTH']);
    }

    public function test_finding_another_schools_record_by_id_returns_nothing(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $foreign = SchoolMembership::factory()->create(['school_id' => $schoolB->id]);

        $this->inSchool($schoolA);

        $this->assertNull(SchoolMembership::find($foreign->id));
    }

    public function test_run_sets_and_restores_the_school_context(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $current = $this->inSchool($schoolA);

        $seen = $current->run($schoolB, fn () => app(CurrentSchool::class)->id());

        $this->assertSame($schoolB->id, $seen);
        $this->assertSame($schoolA->id, $current->id());
    }

    public function test_user_memberships_are_listed_across_schools(): void
    {
        $user = User::factory()->create();
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        SchoolMembership::factory()->create(['school_id' => $schoolA->id, 'user_id' => $user->id]);
        SchoolMembership::factory()->create(['school_id' => $schoolB->id, 'user_id' => $user->id]);

        $this->assertCount(2, $user->memberships);
    }
}
