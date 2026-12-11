<?php

namespace App\Http\Controllers;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(CurrentSchool $currentSchool): View
    {
        $school = $currentSchool->require();
        $membership = $currentSchool->membership();

        $setup = null;

        if (Gate::allows('school.settings.manage')) {
            // Real counts only: no placeholder figures (Blueprint §1.2).
            $setup = [
                'profile_complete' => filled($school->email) && filled($school->phone) && filled($school->city),
                'active_staff' => SchoolMembership::where('membership_status', MembershipStatus::Active)->count(),
                'invited_staff' => SchoolMembership::where('membership_status', MembershipStatus::Invited)->count(),
                'current_year' => AcademicYear::where('is_current', true)->first(),
                'grades' => Grade::count(),
                'subjects' => Subject::count(),
                'sections' => Section::count(),
                'students' => Student::where('status', StudentStatus::Active)->count(),
            ];
        }

        return view('dashboard', [
            'school' => $school,
            'roles' => $membership->roles()->pluck('name'),
            'setup' => $setup,
        ]);
    }
}
