<?php

namespace App\Domains\People\Actions;

use App\Domains\Access\Actions\GrantSchoolRole;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;

/**
 * Corrects a guardian's contact details (Decision #80). Once a guardian
 * has a portal account, the sign-in email is changed through account help
 * instead. Adding an email to a guardian with a verified link invites them.
 */
class UpdateGuardian
{
    public function __construct(
        private readonly GrantSchoolRole $grantRole,
        private readonly CurrentSchool $currentSchool,
    ) {}

    /**
     * @param  array{full_name: string, phone?: ?string, email?: ?string, address?: ?string}  $data
     * @return bool whether the guardian was invited to the portal now
     */
    public function handle(Guardian $guardian, array $data): bool
    {
        return DB::transaction(function () use ($guardian, $data) {
            $values = [
                'full_name' => $data['full_name'],
                'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
                'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
            ];

            if ($guardian->user_id === null) {
                $values['email'] = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
            }

            $guardian->update($values);

            $verified = StudentGuardian::where('guardian_id', $guardian->id)->whereNotNull('verified_at')->exists();

            if ($guardian->user_id === null && $guardian->email !== null && $verified) {
                $user = $this->grantRole->handle($this->currentSchool->require(), $guardian->full_name, $guardian->email, SystemRoles::PARENT);
                $guardian->update(['user_id' => $user->id]);

                return true;
            }

            return false;
        });
    }
}
