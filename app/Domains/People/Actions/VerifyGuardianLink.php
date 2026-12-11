<?php

namespace App\Domains\People\Actions;

use App\Domains\Access\Actions\GrantSchoolRole;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The school confirms a guardian relationship (Blueprint §5.4 parent access).
 * A guardian with an email address is then invited to the parent portal.
 */
class VerifyGuardianLink
{
    public function __construct(
        private readonly GrantSchoolRole $grantRole,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function handle(StudentGuardian $link): void
    {
        if ($link->isVerified()) {
            return;
        }

        DB::transaction(function () use ($link) {
            $link->update(['verified_at' => now(), 'verified_by_user_id' => Auth::id()]);

            $guardian = $link->guardian;

            if ($guardian->email !== null) {
                $user = $this->grantRole->handle($this->currentSchool->require(), $guardian->full_name, $guardian->email, SystemRoles::PARENT);

                if ($guardian->user_id !== $user->id) {
                    $guardian->update(['user_id' => $user->id]);
                }
            }
        });
    }
}
