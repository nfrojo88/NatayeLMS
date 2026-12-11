<?php

namespace App\Domains\Academics\Policies;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Teachers act on the classes assigned to them; staff with the school-wide
 * permission act on every class.
 */
class ClassOfferingPolicy
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function view(User $user, ClassOffering $offering): bool
    {
        return $this->viewAttendance($user, $offering)
            || $this->teach($user, $offering)
            || $this->announce($user, $offering)
            || $this->manageAssignments($user, $offering)
            || $this->manageAssessments($user, $offering);
    }

    public function recordAttendance(User $user, ClassOffering $offering): bool
    {
        return $this->can($user, 'attendance.approve')
            || ($this->can($user, 'attendance.record') && $this->teaches($user, $offering));
    }

    public function viewAttendance(User $user, ClassOffering $offering): bool
    {
        return $this->can($user, 'attendance.view_all') || $this->recordAttendance($user, $offering);
    }

    /**
     * Manage the course content taught to this class.
     */
    public function teach(User $user, ClassOffering $offering): bool
    {
        return $this->can($user, 'courses.manage_all')
            || ($this->can($user, 'courses.manage') && $this->teaches($user, $offering));
    }

    public function announce(User $user, ClassOffering $offering): bool
    {
        return $this->can($user, 'announcements.manage')
            || ($this->can($user, 'announcements.class') && $this->teaches($user, $offering));
    }

    /**
     * Create, grade and release assignments for this class.
     */
    public function manageAssignments(User $user, ClassOffering $offering): bool
    {
        return $this->can($user, 'results.approve')
            || ($this->can($user, 'assignments.manage') && $this->teaches($user, $offering));
    }

    /**
     * Create assessments, enter marks and calculate draft results.
     */
    public function manageAssessments(User $user, ClassOffering $offering): bool
    {
        return $this->can($user, 'results.approve')
            || ($this->can($user, 'assessments.manage') && $this->teaches($user, $offering));
    }

    public function teaches(User $user, ClassOffering $offering): bool
    {
        $membership = $this->currentSchool->membership();

        return $membership !== null
            && $membership->user_id === $user->id
            && $offering->teacher_membership_id === $membership->id;
    }

    private function can(User $user, string $permission): bool
    {
        return Gate::forUser($user)->allows($permission);
    }
}
