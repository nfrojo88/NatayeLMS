<?php

namespace App\Domains\Access\Actions;

use App\Domains\Access\Models\Role;
use App\Domains\Audit\AuditLogger;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\SchoolScope;
use App\Models\User;

/**
 * Gives a person a role in a school, inviting them if they are not a member yet.
 *
 * Used for student and parent accounts, where one person may already be a
 * member (for example a parent of two children, or a teacher who is also a parent).
 */
class GrantSchoolRole
{
    public function __construct(
        private readonly InviteMember $inviteMember,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(School $school, string $name, string $email, string $roleCode): User
    {
        $email = mb_strtolower(trim($email));
        $user = User::where('email', $email)->first();

        $membership = $user === null ? null : SchoolMembership::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $school->id)
            ->where('user_id', $user->id)
            ->first();

        if ($membership === null) {
            return $this->inviteMember->handle($school, $name, $email, [$roleCode])->user;
        }

        $role = Role::availableTo($school)->where('code', $roleCode)->firstOrFail();

        if (! $membership->roles()->whereKey($role->id)->exists()) {
            $membership->roles()->attach($role->id);
            $this->audit->record('membership.role_granted', $membership, null, ['role' => $roleCode], $school->id);
        }

        return $membership->user;
    }
}
