<?php

namespace Database\Seeders;

use App\Domains\Academics\Actions\ApplyStructureTemplate;
use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Academics\Actions\SaveClassOffering;
use App\Domains\Academics\Actions\SetCurrentAcademicYear;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Access\Models\Role;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\AdmitStudent;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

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
        $this->member($school, 'registrar@nataye.test', 'Demo Registrar', SystemRoles::REGISTRAR);
        $teacher = $this->member($school, 'teacher@nataye.test', 'Demo Teacher', SystemRoles::TEACHER);

        app(CurrentSchool::class)->run($school, fn () => $this->academics($school, $teacher));
    }

    /**
     * A current year with terms, subjects, two Grade 1 sections and a few students.
     */
    private function academics(School $school, SchoolMembership $teacher): void
    {
        if (AcademicYear::exists()) {
            return;
        }

        app(ApplyStructureTemplate::class)->handle($school);

        $year = AcademicYear::create(['name' => '2026/27', 'start_date' => '2026-09-01', 'end_date' => '2027-07-15']);
        app(SetCurrentAcademicYear::class)->handle($year);
        app(CreateTerm::class)->handle($year, 'Semester 1', Carbon::parse('2026-09-01'), Carbon::parse('2027-01-31'));
        app(CreateTerm::class)->handle($year, 'Semester 2', Carbon::parse('2027-02-01'), Carbon::parse('2027-07-15'));

        $subjects = collect([['Mathematics', 'MATH'], ['English', 'ENG'], ['Amharic', 'AMH'], ['Environmental Science', 'ENVSC']])
            ->map(fn ($s) => Subject::create(['name' => $s[0], 'code' => $s[1]]));

        $grade1 = Grade::where('grade_number', 1)->firstOrFail();
        $sectionA = Section::create(['academic_year_id' => $year->id, 'grade_id' => $grade1->id, 'name' => 'A', 'capacity' => 40, 'room' => '101']);
        Section::create(['academic_year_id' => $year->id, 'grade_id' => $grade1->id, 'name' => 'B', 'capacity' => 40, 'room' => '102']);

        $offerings = app(SaveClassOffering::class);
        $subjects->each(fn (Subject $subject) => $offerings->create($sectionA, $subject, null, $teacher));

        $admit = app(AdmitStudent::class);
        foreach ([['Abel', 'Tesfaye'], ['Hana', 'Girma'], ['Liya', 'Bekele'], ['Yonas', 'Alemu']] as $i => [$first, $last]) {
            $admit->handle(
                ['admission_number' => sprintf('2026-%03d', $i + 1), 'first_name' => $first, 'last_name' => $last],
                $sectionA,
                ['full_name' => "Parent of {$first}", 'relationship' => 'Parent', 'phone' => sprintf('+2519000000%02d', $i + 1), 'is_primary' => true],
            );
        }
    }

    private function member(School $school, string $email, string $name, string $roleCode): SchoolMembership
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

        return $membership;
    }
}
