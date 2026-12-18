<?php

namespace App\Domains\Academy;

use App\Domains\Access\SystemRoles;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Who buys and whose progress shows, for the web pages and the mobile API
 * alike (Decisions #112, #114): students buy for themselves; parents buy for
 * a linked child with their own login, and see the progress of children
 * whose link allows academic access.
 */
class Members
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly GuardianAccess $guardians,
    ) {}

    public function isStudent(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasRole(SystemRoles::STUDENT);
    }

    public function isParent(): bool
    {
        return $this->guardians->isParent();
    }

    public function canBuy(): bool
    {
        return $this->isStudent() || $this->isParent();
    }

    /**
     * Verified children with their own login.
     *
     * @return Collection<int, User>
     */
    public function children(User $user, bool $academicOnly = false): Collection
    {
        $ids = $this->guardians->links($user)
            ->filter(fn (StudentGuardian $link) => ! $academicOnly || $link->can_view_academic)
            ->map(fn (StudentGuardian $link) => $link->student->user_id)->filter()->values();

        return User::whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * The student a purchase or code is for.
     */
    public function buyingFor(User $user, ?int $studentUserId): User
    {
        if ($this->isStudent()) {
            return $user;
        }
        abort_unless($this->isParent(), 403);

        return $this->children($user)->firstWhere('id', $studentUserId)
            ?? throw ValidationException::withMessages(['student_user_id' => __('Choose which child this is for.')]);
    }

    /**
     * Whose progress the user is looking at: a parent sees one of their
     * children (the first when none is named); anyone else sees their own.
     */
    public function progressOf(User $user, ?int $childId): User
    {
        $children = $this->isParent() ? $this->children($user, academicOnly: true) : collect();
        if ($children->isNotEmpty()) {
            return $childId === null ? $children->first() : ($children->firstWhere('id', $childId) ?? abort(404));
        }
        abort_if($childId !== null, 404);

        return $user;
    }
}
