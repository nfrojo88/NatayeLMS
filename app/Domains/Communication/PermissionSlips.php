<?php

namespace App\Domains\Communication;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Models\ConsentRequest;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Permission slips (Decision #104): who may send and follow them, the
 * students they cover, and telling families.
 */
class PermissionSlips
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public function managesAll(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('announcements.manage');
    }

    /**
     * Sections the current member may send slips to: every current section
     * with announcements.manage, otherwise the sections they are homeroom teacher of.
     *
     * @return Collection<int, Section>
     */
    public function sectionChoices(): Collection
    {
        $yearId = AcademicYear::where('is_current', true)->value('id');
        if ($yearId === null) {
            return collect();
        }

        return Section::where('academic_year_id', $yearId)
            ->unless($this->managesAll(), fn (Builder $q) => $q->where('homeroom_membership_id', $this->currentSchool->membership()?->id ?? 0))
            ->with('grade')
            ->get()
            ->sortBy(fn (Section $s) => [$s->grade->sequence ?? 0, $s->name])
            ->values();
    }

    public function available(): bool
    {
        return $this->managesAll() || $this->sectionChoices()->isNotEmpty();
    }

    /** The sender, staff with announcements.manage, and homeroom teachers of a section it was sent to. */
    public function canFollow(ConsentRequest $request): bool
    {
        $membership = $this->currentSchool->membership();
        if ($membership === null) {
            return false;
        }

        return $this->managesAll()
            || $request->created_by_membership_id === $membership->id
            || $request->sections()->where('homeroom_membership_id', $membership->id)->exists();
    }

    /**
     * Requests the current member may follow, newest event first.
     *
     * @return Builder<ConsentRequest>
     */
    public function visible(): Builder
    {
        $membershipId = $this->currentSchool->membership()?->id ?? 0;

        return ConsentRequest::query()
            ->unless($this->managesAll(), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('created_by_membership_id', $membershipId)
                ->orWhereHas('sections', fn (Builder $s) => $s->where('homeroom_membership_id', $membershipId))))
            ->orderByDesc('event_date');
    }

    /**
     * Students now enrolled in the request's sections.
     *
     * @return Collection<int, Student>
     */
    public function students(ConsentRequest $request): Collection
    {
        $ids = Enrollment::whereIn('section_id', $request->sections()->pluck('sections.id'))
            ->where('status', EnrollmentStatus::Active)->pluck('student_id');

        return Student::whereIn('id', $ids)->orderBy('first_name')->orderBy('last_name')->get();
    }

    /**
     * Requests for a child's current section, newest event first.
     *
     * @return Collection<int, ConsentRequest>
     */
    public function forStudent(Student $student): Collection
    {
        $sectionIds = Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->pluck('section_id');

        return ConsentRequest::whereHas('sections', fn (Builder $q) => $q->whereIn('sections.id', $sectionIds))
            ->with(['responses' => fn ($q) => $q->where('student_id', $student->id)->with('respondedBy')])
            ->orderByDesc('event_date')
            ->get();
    }

    /** Tell the guardians of the given students (all students when null). */
    public function notifyFamilies(ConsentRequest $request, ?Collection $studentIds = null, bool $reminder = false): int
    {
        $ids = $studentIds ?? $this->students($request)->pluck('id');
        $date = $request->event_date->format('D M j');
        $by = $request->respond_by->format('D M j');

        $this->notify->guardians(
            $ids,
            SchoolNotification::KIND_CONSENT,
            ($reminder ? 'Reminder: ' : '')."Permission needed: {$request->title}",
            "For {$date}. Please answer yes or no by {$by} on your child's page.",
        );

        return $ids->count();
    }
}
