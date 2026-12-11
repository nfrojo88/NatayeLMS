<?php

namespace Tests;

use App\Domains\Access\Models\Role;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Http\Middleware\ResolveCurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = AccessSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Create a user who is an active member of the school with the given roles.
     *
     * @param  list<string>|string  $roleCodes
     */
    protected function memberOf(School $school, array|string $roleCodes, ?User $user = null): User
    {
        $user ??= User::factory()->create();

        $membership = app(CurrentSchool::class)->run($school, fn () => SchoolMembership::factory()->create([
            'school_id' => $school->id,
            'user_id' => $user->id,
        ]));

        $membership->roles()->sync(
            Role::whereNull('school_id')->whereIn('code', (array) $roleCodes)->pluck('id'),
        );

        return $user;
    }

    protected function membershipOf(User $user, School $school): SchoolMembership
    {
        return SchoolMembership::acrossSchools()
            ->where('school_id', $school->id)
            ->where('user_id', $user->id)
            ->firstOrFail();
    }

    /**
     * Sign in as the user with the given school chosen.
     */
    protected function actingInSchool(User $user, School $school): static
    {
        return $this->actingAs($user)->withSession([ResolveCurrentSchool::SESSION_KEY => $school->id]);
    }

    protected function inSchool(School $school): CurrentSchool
    {
        $current = app(CurrentSchool::class);
        $current->set($school);

        return $current;
    }
}
