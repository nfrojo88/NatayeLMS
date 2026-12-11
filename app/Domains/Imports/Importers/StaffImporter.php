<?php

namespace App\Domains\Imports\Importers;

use App\Domains\Access\Actions\InviteMember;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * One row = one staff member to invite. "roles" holds role codes separated by ";".
 */
class StaffImporter implements RowImporter
{
    public function __construct(
        private readonly InviteMember $inviteMember,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public static function requiredColumns(): array
    {
        return ['name', 'email', 'roles'];
    }

    public static function columns(): array
    {
        return ['name', 'email', 'roles'];
    }

    public function import(array $row): void
    {
        $row['roles'] = array_values(array_filter(array_map('trim', explode(';', $row['roles'] ?? ''))));

        $data = Validator::make($row, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(SystemRoles::staffRoleCodes())],
        ], [
            'roles.*.in' => 'Roles must be among: '.implode(', ', SystemRoles::staffRoleCodes()).'.',
        ])->validate();

        $this->inviteMember->handle($this->currentSchool->require(), $data['name'], $data['email'], $data['roles']);
    }
}
