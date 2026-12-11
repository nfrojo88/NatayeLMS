<?php

namespace App\Domains\ParentPortal;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Which children a parent may see (Blueprint §5.3 I): only students linked
 * to one of the user's guardian records in the current school, and only
 * once staff have verified the link. Grades and coursework also need the
 * link's academic permission.
 */
class GuardianAccess
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function isParent(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasRole(SystemRoles::PARENT);
    }

    /**
     * Verified links of the user, with their students, ordered by name.
     *
     * @return Collection<int, StudentGuardian>
     */
    public function links(User $user): Collection
    {
        return $this->allLinks($user)
            ->sortByDesc('can_view_academic')
            ->unique('student_id')
            ->sortBy(fn (StudentGuardian $link) => [$link->student->first_name, $link->student->last_name])
            ->values();
    }

    /**
     * The user's verified link to this student, or null.
     */
    public function link(User $user, Student $student): ?StudentGuardian
    {
        $links = $this->allLinks($user)->where('student_id', $student->id);

        // With two guardian records for the same child, the most permissive link wins.
        return $links->firstWhere('can_view_academic', true) ?? $links->first();
    }

    /**
     * @return Collection<int, StudentGuardian>
     */
    private function allLinks(User $user): Collection
    {
        if (! $this->isParent()) {
            return collect();
        }

        return StudentGuardian::whereNotNull('verified_at')
            ->whereIn('guardian_id', Guardian::where('user_id', $user->id)->select('id'))
            ->with('student')
            ->get();
    }
}
