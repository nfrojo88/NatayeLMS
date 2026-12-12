<?php

namespace App\Http\Controllers\Learn\Concerns;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;

trait ResolvesStudent
{
    /**
     * The student record of the signed-in student member.
     */
    protected function currentStudent(CurrentSchool $currentSchool): Student
    {
        $membership = $currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403);

        return Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));
    }
}
