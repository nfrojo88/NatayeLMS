<?php

namespace App\Domains\Access\Actions;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Suspends or restores a person's access to one school.
 */
class SetMembershipStatus
{
    public function suspend(SchoolMembership $membership, User $actor): void
    {
        if ($membership->user_id === $actor->id) {
            throw ValidationException::withMessages(['membership' => __('You cannot suspend your own access.')]);
        }

        if ($membership->hasRole(SystemRoles::SCHOOL_ADMIN) && LastSchoolAdmin::is($membership)) {
            throw ValidationException::withMessages(['membership' => __('A school must keep at least one active School Admin.')]);
        }

        $membership->update(['membership_status' => MembershipStatus::Suspended]);
    }

    public function reactivate(SchoolMembership $membership): void
    {
        if ($membership->membership_status !== MembershipStatus::Suspended) {
            return;
        }

        $membership->update([
            'membership_status' => $membership->user->hasAcceptedInvitation()
                ? MembershipStatus::Active
                : MembershipStatus::Invited,
        ]);
    }
}
