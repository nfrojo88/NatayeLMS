<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Enums\AnnouncementAudience;
use App\Domains\Communication\Models\Announcement;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Who sees an announcement, and who is notified about it.
 *
 * - Staff see every announcement of the school.
 * - Students see "all", "students" and announcements for their classes.
 * - Parents see "all", "parents" and announcements for the classes of
 *   children they are verified for.
 */
class AnnouncementAudienceResolver
{
    /**
     * Limit an announcement query to what the member may see.
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function visibleTo(Builder $query, SchoolMembership $membership): Builder
    {
        if ($membership->isStaff()) {
            return $query;
        }

        $audiences = [AnnouncementAudience::All];
        $studentIds = collect();

        if ($membership->hasRole(SystemRoles::STUDENT)) {
            $audiences[] = AnnouncementAudience::Students;
            $studentIds = $studentIds->merge(Student::where('user_id', $membership->user_id)->pluck('id'));
        }

        if ($membership->hasRole(SystemRoles::PARENT)) {
            $audiences[] = AnnouncementAudience::Parents;
            $studentIds = $studentIds->merge($this->verifiedChildIds($membership->user_id));
        }

        $offeringIds = $this->offeringIdsFor($studentIds);

        return $query->where(fn (Builder $q) => $q
            ->whereIn('audience_type', $audiences)
            ->orWhere(fn (Builder $c) => $c
                ->where('audience_type', AnnouncementAudience::Classes)
                ->whereHas('targets', fn (Builder $t) => $t
                    ->where('target_type', Announcement::TARGET_CLASS_OFFERING)
                    ->whereIn('target_id', $offeringIds))));
    }

    /**
     * Users to notify when the announcement is published. Only active
     * members of the school; the author is left out.
     *
     * @return EloquentCollection<int, User>
     */
    public function recipients(Announcement $announcement): EloquentCollection
    {
        $userIds = match ($announcement->audience_type) {
            AnnouncementAudience::All => $this->activeMembers()->pluck('user_id'),
            AnnouncementAudience::Staff => $this->activeMembers()
                ->whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()))
                ->pluck('user_id'),
            AnnouncementAudience::Students => $this->studentUserIds(Student::query()),
            AnnouncementAudience::Parents => $this->guardianUserIds(StudentGuardian::query()),
            AnnouncementAudience::Classes => $this->classUserIds($announcement->targetOfferingIds()),
        };

        $activeUserIds = $this->activeMembers()->pluck('user_id');

        return User::whereIn('id', $userIds->intersect($activeUserIds)->unique()->values())
            ->whereKeyNot($announcement->created_by_user_id ?? 0)
            ->get();
    }

    /**
     * @param  list<int>  $offeringIds
     * @return Collection<int, int>
     */
    private function classUserIds(array $offeringIds): Collection
    {
        $sectionIds = ClassOffering::whereIn('id', $offeringIds)->pluck('section_id');
        $studentIds = Enrollment::whereIn('section_id', $sectionIds)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('student_id');

        return $this->studentUserIds(Student::whereIn('id', $studentIds))
            ->merge($this->guardianUserIds(StudentGuardian::whereIn('student_id', $studentIds)));
    }

    /**
     * @param  Builder<Student>  $students
     * @return Collection<int, int>
     */
    private function studentUserIds(Builder $students): Collection
    {
        return $students->where('status', StudentStatus::Active)->whereNotNull('user_id')->pluck('user_id');
    }

    /**
     * Guardians verified for a student who accept notifications.
     *
     * @param  Builder<StudentGuardian>  $links
     * @return Collection<int, int>
     */
    private function guardianUserIds(Builder $links): Collection
    {
        $guardianIds = $links->whereNotNull('verified_at')
            ->where('can_receive_notifications', true)
            ->pluck('guardian_id');

        return Guardian::whereIn('id', $guardianIds)->whereNotNull('user_id')->pluck('user_id');
    }

    /**
     * @return Collection<int, int>
     */
    private function verifiedChildIds(int $userId): Collection
    {
        return StudentGuardian::whereNotNull('verified_at')
            ->whereIn('guardian_id', Guardian::where('user_id', $userId)->select('id'))
            ->pluck('student_id');
    }

    /**
     * @param  Collection<int, int>  $studentIds
     * @return Collection<int, int>
     */
    private function offeringIdsFor(Collection $studentIds): Collection
    {
        if ($studentIds->isEmpty()) {
            return collect();
        }

        $sectionIds = Enrollment::whereIn('student_id', $studentIds)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('section_id');

        return ClassOffering::whereIn('section_id', $sectionIds)->pluck('id');
    }

    /**
     * @return Builder<SchoolMembership>
     */
    private function activeMembers(): Builder
    {
        return SchoolMembership::where('membership_status', MembershipStatus::Active);
    }
}
