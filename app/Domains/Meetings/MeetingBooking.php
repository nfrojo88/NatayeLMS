<?php

namespace App\Domains\Meetings;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Meetings\Models\MeetingSlot;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Parent–teacher meetings (Decision #90): teachers offer times, guardians
 * on a verified link book one for their child with a teacher of the
 * child's classes this year, and either side can cancel.
 */
class MeetingBooking
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    /**
     * Make back-to-back slots on one day.
     *
     * @return int how many slots were made
     */
    public function offer(SchoolMembership $teacher, string $date, string $from, string $to, int $length, ?string $location): int
    {
        $school = $this->currentSchool->require();
        $tz = $school->tz();
        $start = CarbonImmutable::parse("{$date} {$from}", $tz);
        $end = CarbonImmutable::parse("{$date} {$to}", $tz);
        $today = $school->today();

        if ($start->startOfDay()->lt($today) || $start->startOfDay()->gt($today->addDays(MeetingSlot::MAX_DAYS_AHEAD))) {
            throw ValidationException::withMessages(['date' => __('Choose a day from today up to :days days ahead.', ['days' => MeetingSlot::MAX_DAYS_AHEAD])]);
        }
        if (! $end->gt($start)) {
            throw ValidationException::withMessages(['to' => __('The end must be after the start.')]);
        }
        if ($start->lte(now())) {
            throw ValidationException::withMessages(['from' => __('The first meeting must start later than now.')]);
        }

        $count = intdiv((int) $start->diffInMinutes($end), $length);
        if ($count < 1) {
            throw ValidationException::withMessages(['to' => __('There is no room for one meeting between these times.')]);
        }
        if ($count > MeetingSlot::MAX_PER_BATCH) {
            throw ValidationException::withMessages(['to' => __('At most :count meetings can be made at once.', ['count' => MeetingSlot::MAX_PER_BATCH])]);
        }

        $last = $start->addMinutes($count * $length);
        $overlaps = MeetingSlot::where('teacher_membership_id', $teacher->id)
            ->whereNull('cancelled_at')
            ->where('starts_at', '<', $last->utc())
            ->where('ends_at', '>', $start->utc())
            ->exists();
        if ($overlaps) {
            throw ValidationException::withMessages(['from' => __('You already offer meetings at some of these times.')]);
        }

        DB::transaction(function () use ($teacher, $start, $count, $length, $location) {
            for ($i = 0; $i < $count; $i++) {
                MeetingSlot::create([
                    'teacher_membership_id' => $teacher->id,
                    'starts_at' => $start->addMinutes($i * $length)->utc(),
                    'ends_at' => $start->addMinutes(($i + 1) * $length)->utc(),
                    'location' => $location === null || trim($location) === '' ? null : trim($location),
                ]);
            }
        });

        return $count;
    }

    /**
     * Teachers of the child's classes in the current year.
     *
     * @return Collection<int, SchoolMembership>
     */
    public function teachersOf(Student $student): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();
        if ($year === null) {
            return collect();
        }

        $sectionIds = Enrollment::where('student_id', $student->id)
            ->where('academic_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('section_id');

        $offerings = ClassOffering::whereIn('section_id', $sectionIds)
            ->whereNotNull('teacher_membership_id')
            ->with(['subject', 'teacher.user'])
            ->get();

        $teachers = $offerings->groupBy('teacher_membership_id')
            ->map(function (Collection $taught) {
                $teacher = $taught->first()->teacher;
                $teacher->setAttribute('subjects', $taught->pluck('subject.name')->unique()->sort()->values()->join(', '));
                $teacher->setAttribute('is_homeroom', false);

                return $teacher;
            });

        // The section's homeroom teacher, first in the list (Decision #93).
        $homeroom = Section::whereIn('id', $sectionIds)->whereNotNull('homeroom_membership_id')->with('homeroomTeacher.user')->get()
            ->mapWithKeys(function (Section $section) use ($teachers) {
                $teacher = $teachers->get($section->homeroom_membership_id) ?? $section->homeroomTeacher;
                $subjects = $teachers->has($section->homeroom_membership_id) ? $teacher->getAttribute('subjects') : null;
                $teacher->setAttribute('subjects', trim(__('Homeroom teacher').($subjects ? ' · '.$subjects : '')));
                $teacher->setAttribute('is_homeroom', true);

                return [$teacher->id => $teacher];
            });

        return $homeroom->union($teachers)
            ->filter(fn (SchoolMembership $t) => $t->user !== null)
            ->sortBy(fn (SchoolMembership $t) => [$t->getAttribute('is_homeroom') ? 0 : 1, $t->user->name])
            ->values();
    }

    public function book(MeetingSlot $slot, Student $student, User $by, ?string $note): void
    {
        if ($slot->isBooked() || ! $slot->isOpenForChanges()) {
            throw ValidationException::withMessages(['slot' => __('This time can no longer be booked.')]);
        }
        if (! $this->teachersOf($student)->contains('id', $slot->teacher_membership_id)) {
            throw ValidationException::withMessages(['slot' => __('This teacher does not teach your child this year.')]);
        }
        $already = MeetingSlot::upcoming()
            ->where('teacher_membership_id', $slot->teacher_membership_id)
            ->where('student_id', $student->id)
            ->exists();
        if ($already) {
            throw ValidationException::withMessages(['slot' => __('You already have a meeting booked with this teacher for this child. Cancel it first to choose another time.')]);
        }

        $note = $note === null || trim($note) === '' ? null : trim($note);
        $taken = MeetingSlot::whereKey($slot->id)
            ->whereNull('student_id')
            ->whereNull('cancelled_at')
            ->update(['student_id' => $student->id, 'booked_by_user_id' => $by->id, 'booked_at' => now(), 'parent_note' => $note]);
        if ($taken !== 1) {
            throw ValidationException::withMessages(['slot' => __('Someone has just booked this time. Please choose another.')]);
        }

        $this->tellTeacher($slot, 'Meeting booked', "{$by->name} booked a meeting about {$student->first_name} on {$this->when($slot)}.".($note ? " Note: {$note}" : ''));
    }

    public function cancelByGuardian(MeetingSlot $slot, Student $student, User $by): void
    {
        if ($slot->student_id !== $student->id || ! $slot->isOpenForChanges()) {
            throw ValidationException::withMessages(['slot' => __('This meeting can no longer be cancelled here. Please contact the school.')]);
        }

        $slot->update(['student_id' => null, 'booked_by_user_id' => null, 'booked_at' => null, 'parent_note' => null]);

        $this->tellTeacher($slot, 'Meeting cancelled', "{$by->name} cancelled the meeting about {$student->first_name} on {$this->when($slot)}. The time is free again.");
    }

    /**
     * The teacher takes a time back: a free one is removed, a booked one is
     * cancelled and the child's guardians are told why.
     */
    public function withdraw(MeetingSlot $slot, ?string $reason): void
    {
        if (! $slot->isBooked()) {
            $slot->delete();

            return;
        }

        $reason = trim((string) $reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['cancel_reason' => __('Tell the family why the meeting is cancelled.')]);
        }

        $slot->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);
        $slot->loadMissing('teacher.user');

        $this->notify->guardians(
            [$slot->student_id],
            SchoolNotification::KIND_MEETING,
            'Meeting cancelled',
            "{$slot->teacher->user->name} cancelled the meeting on {$this->when($slot)}. {$reason}",
        );
    }

    public function when(MeetingSlot $slot): string
    {
        return $this->currentSchool->require()->local($slot->starts_at, 'D M j, H:i');
    }

    private function tellTeacher(MeetingSlot $slot, string $title, string $body): void
    {
        $school = $this->currentSchool->require();
        $slot->loadMissing('teacher.user');

        if ($slot->teacher->user !== null) {
            $slot->teacher->user->notify(new SchoolNotification(
                $school->id, $school->name, SchoolNotification::KIND_MEETING, $title, $body, route('school.meetings.index'),
            ));
        }
    }
}
