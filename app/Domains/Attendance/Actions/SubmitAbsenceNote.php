<?php

namespace App\Domains\Attendance\Actions;

use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AbsenceReason;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * A guardian reports an absence, or the school writes down one it was
 * told about by phone or on paper (accepted straight away). Decision #81.
 */
class SubmitAbsenceNote
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly ReviewAbsenceNote $review,
    ) {}

    /**
     * @param  array{starts_on: string, ends_on?: ?string, reason: string, details?: ?string}  $data
     */
    public function handle(Student $student, User $by, array $data, ?int $guardianId = null, bool $acceptNow = false): AbsenceNote
    {
        $today = $this->currentSchool->require()->today();
        $from = CarbonImmutable::parse($data['starts_on'])->startOfDay();
        $to = CarbonImmutable::parse(filled($data['ends_on'] ?? null) ? $data['ends_on'] : $data['starts_on'])->startOfDay();

        if ($to->lt($from)) {
            throw ValidationException::withMessages(['ends_on' => __('The last day cannot be before the first day.')]);
        }
        if ($from->diffInDays($to) + 1 > AbsenceNote::MAX_DAYS) {
            throw ValidationException::withMessages(['ends_on' => __('One note can cover at most :days days.', ['days' => AbsenceNote::MAX_DAYS])]);
        }
        if ($from->lt($today->subDays(AbsenceNote::MAX_DAYS_BACK))) {
            throw ValidationException::withMessages(['starts_on' => __('Notes can be given for at most :days days back. Please contact the school.', ['days' => AbsenceNote::MAX_DAYS_BACK])]);
        }
        if ($to->gt($today->addDays(AbsenceNote::MAX_DAYS_AHEAD))) {
            throw ValidationException::withMessages(['ends_on' => __('Notes can be given for at most :days days ahead.', ['days' => AbsenceNote::MAX_DAYS_AHEAD])]);
        }

        $overlap = AbsenceNote::where('student_id', $student->id)
            ->whereIn('status', [AbsenceNoteStatus::Pending, AbsenceNoteStatus::Approved])
            ->covering($from, $to)
            ->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['starts_on' => __('There is already a note for some of these days.')]);
        }

        $details = trim((string) ($data['details'] ?? ''));

        $note = AbsenceNote::create([
            'student_id' => $student->id,
            'guardian_id' => $guardianId,
            'submitted_by_user_id' => $by->id,
            'starts_on' => $from->toDateString(),
            'ends_on' => $to->toDateString(),
            'reason' => AbsenceReason::from($data['reason']),
            'details' => $details === '' ? null : mb_substr($details, 0, 1000),
        ]);

        if ($acceptNow) {
            $this->review->handle($note, $by, true, null, notify: false);
        }

        return $note;
    }
}
