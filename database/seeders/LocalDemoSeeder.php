<?php

namespace Database\Seeders;

use App\Domains\Access\Models\Role;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local development accounts. All passwords are "password".
 */
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'platform@nataye.test'], [
            'name' => 'Platform Admin',
            'password' => 'password',
            'email_verified_at' => now(),
        ])->forceFill(['is_platform_admin' => true])->save();

        $school = School::firstOrCreate(['code' => 'DEMO'], [
            'name' => 'Nataye Demo School',
            'slug' => 'nataye-demo-school',
            'timezone' => 'Africa/Addis_Ababa',
            'status' => SchoolStatus::Active,
            'settings_json' => School::DEFAULT_SETTINGS,
        ]);

        $this->member($school, 'admin@nataye.test', 'Demo School Admin', SystemRoles::SCHOOL_ADMIN);
        $this->member($school, 'teacher@nataye.test', 'Demo Teacher', SystemRoles::TEACHER);
    }

    private function member(School $school, string $email, string $name, string $roleCode): void
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $membership = SchoolMembership::acrossSchools()->firstOrCreate(
            ['school_id' => $school->id, 'user_id' => $user->id],
            ['membership_status' => MembershipStatus::Active, 'joined_at' => now()],
        );

        $membership->roles()->syncWithoutDetaching(
            Role::whereNull('school_id')->where('code', $roleCode)->pluck('id'),
        );
    }
}
