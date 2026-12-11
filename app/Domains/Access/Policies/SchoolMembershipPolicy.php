<?php

namespace App\Domains\Access\Policies;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class SchoolMembershipPolicy
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function viewAny(User $user): bool
    {
        return Gate::forUser($user)->allows('staff.view');
    }

    public function create(User $user): bool
    {
        return Gate::forUser($user)->allows('staff.invite');
    }

    public function update(User $user, SchoolMembership $membership): bool
    {
        return $this->inCurrentSchool($membership) && Gate::forUser($user)->allows('staff.manage');
    }

    private function inCurrentSchool(SchoolMembership $membership): bool
    {
        return $membership->school_id === $this->currentSchool->id();
    }
}
