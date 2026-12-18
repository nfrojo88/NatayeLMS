<?php

namespace App\Domains\Activities;

use App\Domains\Activities\Models\Club;
use App\Domains\Activities\Models\ClubMember;
use App\Domains\Activities\Models\ClubNotice;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Who runs clubs, and joining and leaving them (Decision #107).
 */
class Clubs
{
    /** Clubs a student may belong to at once. */
    public const MAX_PER_STUDENT = 3;

    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public function managesAll(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('clubs.manage');
    }

    public function canRun(Club $club): bool
    {
        $membership = $this->currentSchool->membership();

        return $membership !== null && ($this->managesAll() || $club->leader_membership_id === $membership->id);
    }

    /** Staff who manage clubs, or lead at least one running club. */
    public function available(): bool
    {
        $membership = $this->currentSchool->membership();

        return $membership !== null && ($this->managesAll()
            || Club::running()->where('leader_membership_id', $membership->id)->exists());
    }

    /** @return Collection<int, Club> */
    public function forStudent(Student $student): Collection
    {
        return Club::running()->whereHas('members', fn ($q) => $q->where('student_id', $student->id))
            ->with(['leader.user', 'notices' => fn ($q) => $q->latest()->limit(5)])->orderBy('name')->get();
    }

    /**
     * Add a student. Staff may add to a club that is closed to joining; the
     * other limits apply to everyone.
     */
    public function join(Club $club, Student $student, bool $byStaff, string $field = 'admission_number'): ClubMember
    {
        if ($club->archived_at !== null) {
            throw ValidationException::withMessages([$field => __('This club has closed.')]);
        }
        if (! $byStaff && ! $club->open_to_join) {
            throw ValidationException::withMessages([$field => __('Ask the club leader to add you.')]);
        }
        if ($student->status !== StudentStatus::Active) {
            throw ValidationException::withMessages([$field => __('Only current students can join clubs.')]);
        }

        return DB::transaction(function () use ($club, $student, $field) {
            $club = Club::whereKey($club->id)->lockForUpdate()->firstOrFail();
            if (ClubMember::where('club_id', $club->id)->where('student_id', $student->id)->exists()) {
                throw ValidationException::withMessages([$field => __(':name is already in this club.', ['name' => $student->first_name])]);
            }
            if ($club->capacity !== null && ClubMember::where('club_id', $club->id)->count() >= $club->capacity) {
                throw ValidationException::withMessages([$field => __('This club is full.')]);
            }
            $count = ClubMember::where('student_id', $student->id)->whereHas('club', fn ($q) => $q->whereNull('archived_at'))->count();
            if ($count >= self::MAX_PER_STUDENT) {
                throw ValidationException::withMessages([$field => __(':name is already in :count clubs.', ['name' => $student->first_name, 'count' => self::MAX_PER_STUDENT])]);
            }

            return ClubMember::create(['club_id' => $club->id, 'student_id' => $student->id, 'added_by_user_id' => auth()->id()]);
        });
    }

    public function postNotice(Club $club, string $body): ClubNotice
    {
        $notice = ClubNotice::create([
            'club_id' => $club->id,
            'body' => $body,
            'posted_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        $this->notify->handle(
            $club->members()->pluck('student_id'),
            SchoolNotification::KIND_CLUB,
            "Club notice: {$club->name}",
            Str::limit($body, 300),
            route('learn.clubs'),
            true,
        );

        return $notice;
    }
}
