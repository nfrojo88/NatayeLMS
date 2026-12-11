<?php

namespace App\Domains\Learning\Policies;

use App\Domains\Learning\Models\Course;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * A teacher manages a course they created or one taught to a class assigned
 * to them; courses.manage_all covers every course.
 */
class CoursePolicy
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function manage(User $user, Course $course): bool
    {
        if (Gate::forUser($user)->allows('courses.manage_all')) {
            return true;
        }

        $membership = $this->currentSchool->membership();

        if ($membership === null || $membership->user_id !== $user->id || Gate::forUser($user)->denies('courses.manage')) {
            return false;
        }

        return $course->created_by_membership_id === $membership->id
            || $course->sections()
                ->whereHas('offering', fn (Builder $q) => $q->where('teacher_membership_id', $membership->id))
                ->exists();
    }
}
