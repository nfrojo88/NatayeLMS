<?php

namespace App\Domains\Access\Actions;

use App\Domains\Access\Models\Role;
use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Audit\AuditLogger;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds a person to a school with one or more roles and emails them.
 *
 * A new person gets an account without a password and an invitation link.
 * Someone who already has an account is added and told to sign in.
 */
class InviteMember
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<string>  $roleCodes
     */
    public function handle(School $school, string $name, string $email, array $roleCodes): SchoolMembership
    {
        $email = mb_strtolower(trim($email));

        $membership = $this->currentSchool->run($school, function () use ($school, $name, $email, $roleCodes) {
            return DB::transaction(function () use ($school, $name, $email, $roleCodes) {
                $roles = Role::availableTo($school)->whereIn('code', $roleCodes)->get();

                if ($roles->isEmpty() || $roles->count() !== count(array_unique($roleCodes))) {
                    throw ValidationException::withMessages(['roles' => __('Choose valid roles for this school.')]);
                }

                $user = User::firstOrCreate(['email' => $email], ['name' => $name]);

                if (SchoolMembership::where('user_id', $user->id)->exists()) {
                    throw ValidationException::withMessages(['email' => __('This person is already a member of this school.')]);
                }

                $membership = SchoolMembership::create([
                    'user_id' => $user->id,
                    'membership_status' => $user->hasAcceptedInvitation()
                        ? MembershipStatus::Active
                        : MembershipStatus::Invited,
                    'joined_at' => $user->hasAcceptedInvitation() ? now() : null,
                ]);

                $membership->roles()->sync($roles->pluck('id'));

                $this->audit->record('membership.roles_assigned', $membership, null, [
                    'roles' => $roles->pluck('code')->sort()->values()->all(),
                ]);

                return $membership;
            });
        });

        $membership->user->notify(new SchoolInvitation($school));

        return $membership;
    }
}
