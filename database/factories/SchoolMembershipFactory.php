<?php

namespace Database\Factories;

use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolMembership>
 */
class SchoolMembershipFactory extends Factory
{
    protected $model = SchoolMembership::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'membership_status' => MembershipStatus::Active,
            'joined_at' => now(),
        ];
    }

    public function invited(): static
    {
        return $this->state(fn () => ['membership_status' => MembershipStatus::Invited, 'joined_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['membership_status' => MembershipStatus::Suspended]);
    }
}
