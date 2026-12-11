<?php

namespace App\Domains\Access\Actions;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;

final class LastSchoolAdmin
{
    /**
     * Whether this membership is the only active School Admin of its school.
     */
    public static function is(SchoolMembership $membership): bool
    {
        if (! $membership->isActive()) {
            return false;
        }

        $others = SchoolMembership::acrossSchools()
            ->where('school_id', $membership->school_id)
            ->whereKeyNot($membership->id)
            ->where('membership_status', MembershipStatus::Active)
            ->whereHas('roles', fn (Builder $q) => $q->where('code', SystemRoles::SCHOOL_ADMIN))
            ->exists();

        return ! $others;
    }
}
