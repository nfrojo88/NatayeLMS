<?php

namespace App\Domains\Access\Actions;

use App\Domains\Access\Models\Role;
use App\Domains\Access\SystemRoles;
use App\Domains\Audit\AuditLogger;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateMemberRoles
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<string>  $roleCodes
     */
    public function handle(SchoolMembership $membership, array $roleCodes): void
    {
        DB::transaction(function () use ($membership, $roleCodes) {
            $roles = Role::availableTo($membership->school)->whereIn('code', $roleCodes)->get();

            if ($roles->isEmpty() || $roles->count() !== count(array_unique($roleCodes))) {
                throw ValidationException::withMessages(['roles' => __('Choose at least one valid role.')]);
            }

            $before = $membership->roles()->pluck('code')->sort()->values()->all();
            $after = $roles->pluck('code')->sort()->values()->all();

            if (in_array(SystemRoles::SCHOOL_ADMIN, $before, true)
                && ! in_array(SystemRoles::SCHOOL_ADMIN, $after, true)
                && LastSchoolAdmin::is($membership)) {
                throw ValidationException::withMessages(['roles' => __('A school must keep at least one active School Admin.')]);
            }

            $membership->roles()->sync($roles->pluck('id'));
            $membership->flushPermissionCache();

            if ($before !== $after) {
                $this->audit->record('membership.roles_updated', $membership, ['roles' => $before], ['roles' => $after]);
            }
        });
    }
}
