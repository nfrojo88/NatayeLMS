<?php

namespace App\Domains\Access\Actions;

use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\SchoolScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Sets the invited person's password and activates their pending memberships.
 */
class AcceptInvitation
{
    public function handle(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password) {
            $user->forceFill([
                'password' => $password,
                // The person proved they control the address by opening the emailed link.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            SchoolMembership::withoutGlobalScope(SchoolScope::class)
                ->where('user_id', $user->id)
                ->where('membership_status', MembershipStatus::Invited)
                ->get()
                ->each(fn (SchoolMembership $membership) => $membership->update([
                    'membership_status' => MembershipStatus::Active,
                    'joined_at' => now(),
                ]));
        });
    }
}
