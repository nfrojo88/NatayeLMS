<?php

namespace App\Domains\Search;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Http\Controllers\School\Classroom\ClassController;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * One search box for the whole school (Decision #84).
 *
 * Each group is searched only when the user may already open that list,
 * so search never shows more than the rest of the app does. Every query
 * runs inside the current school's scope.
 */
class QuickSearch
{
    public const LIMIT = 8;

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * Whether the user can search anything at all in this school.
     */
    public function available(User $user): bool
    {
        return $this->groupsFor($user) !== [];
    }

    /**
     * @return list<string>
     */
    public function groupsFor(User $user): array
    {
        $gate = Gate::forUser($user);

        return array_values(array_filter([
            $gate->allows('students.view') ? 'students' : null,
            $gate->allows('guardians.manage') ? 'guardians' : null,
            $gate->allows('staff.view') ? 'staff' : null,
            $gate->any(ClassController::PERMISSIONS) ? 'classes' : null,
            $gate->allows('academics.view') ? 'sections' : null,
        ]));
    }

    /**
     * @return array<string, Collection<int, array{title: string, detail: ?string, url: string}>>
     */
    public function search(User $user, string $term): array
    {
        $like = '%'.addcslashes(trim($term), '\\%_').'%';
        $results = [];

        foreach ($this->groupsFor($user) as $group) {
            $results[$group] = match ($group) {
                'students' => $this->students($like),
                'guardians' => $this->guardians($like),
                'staff' => $this->staff($user, $like),
                'classes' => $this->classes($user, $like),
                'sections' => $this->sections($like),
            };
        }

        return $results;
    }

    /**
     * @return Collection<int, array{title: string, detail: ?string, url: string}>
     */
    private function students(string $like): Collection
    {
        return Student::query()
            ->where(fn (Builder $q) => $q
                ->where('admission_number', 'like', $like)
                ->orWhere('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", [$like]))
            ->with('activeEnrollment.section.grade')
            ->orderBy('last_name')->orderBy('first_name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Student $student) => [
                'title' => $student->fullName(),
                'detail' => collect([$student->admission_number, $student->activeEnrollment?->section->label()])->filter()->implode(' · '),
                'url' => route('school.students.show', $student),
            ]);
    }

    /**
     * @return Collection<int, array{title: string, detail: ?string, url: string}>
     */
    private function guardians(string $like): Collection
    {
        return Guardian::query()
            ->where(fn (Builder $q) => $q
                ->where('full_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like))
            ->orderBy('full_name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Guardian $guardian) => [
                'title' => $guardian->full_name,
                'detail' => collect([$guardian->phone, $guardian->email])->filter()->implode(' · '),
                'url' => route('school.guardians.show', $guardian),
            ]);
    }

    /**
     * @return Collection<int, array{title: string, detail: ?string, url: string}>
     */
    private function staff(User $user, string $like): Collection
    {
        $canEdit = Gate::forUser($user)->allows('staff.manage');

        return SchoolMembership::query()
            ->where('school_id', $this->currentSchool->id())
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()))
            ->whereHas('user', fn (Builder $q) => $q
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like))
            ->with(['user', 'roles'])
            ->limit(self::LIMIT)
            ->get()
            ->sortBy(fn (SchoolMembership $m) => $m->user->name)
            ->values()
            ->map(fn (SchoolMembership $membership) => [
                'title' => $membership->user->name,
                'detail' => $membership->roles->pluck('name')->join(', '),
                'url' => $canEdit ? route('school.staff.edit', $membership) : route('school.staff.index'),
            ]);
    }

    /**
     * The same classes the user sees on the classes page.
     *
     * @return Collection<int, array{title: string, detail: ?string, url: string}>
     */
    private function classes(User $user, string $like): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();

        if ($year === null) {
            return collect();
        }

        $seeAll = Gate::forUser($user)->any(['attendance.view_all', 'courses.manage_all', 'results.approve']);

        return ClassOffering::where('academic_year_id', $year->id)
            ->when(! $seeAll, fn (Builder $q) => $q->where('teacher_membership_id', $this->currentSchool->membership()->id))
            ->where(fn (Builder $q) => $q
                ->whereHas('subject', fn (Builder $s) => $s->where('name', 'like', $like))
                ->orWhereHas('section', fn (Builder $s) => $s
                    ->where('name', 'like', $like)
                    ->orWhereHas('grade', fn (Builder $g) => $g->where('name', 'like', $like))
                    ->orWhereRaw("CONCAT((SELECT grades.name FROM grades WHERE grades.id = sections.grade_id), ' ', sections.name) LIKE ?", [$like])))
            ->with(['subject', 'section.grade', 'teacher.user'])
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (ClassOffering $offering) => [
                'title' => $offering->label(),
                'detail' => $offering->teacher?->user->name,
                'url' => route('school.classes.show', $offering),
            ]);
    }

    /**
     * @return Collection<int, array{title: string, detail: ?string, url: string}>
     */
    private function sections(string $like): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();

        if ($year === null) {
            return collect();
        }

        return Section::where('academic_year_id', $year->id)
            ->where(fn (Builder $q) => $q
                ->where('name', 'like', $like)
                ->orWhereHas('grade', fn (Builder $g) => $g->where('name', 'like', $like))
                ->orWhereRaw("CONCAT((SELECT grades.name FROM grades WHERE grades.id = sections.grade_id), ' ', sections.name) LIKE ?", [$like]))
            ->with(['grade', 'academicYear'])
            ->withCount('activeEnrollments')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Section $section) => [
                'title' => $section->label(),
                'detail' => trans_choice(':count student|:count students', $section->active_enrollments_count, ['count' => $section->active_enrollments_count]),
                'url' => route('school.academics.sections.show', $section),
            ]);
    }
}
