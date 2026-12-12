<?php

namespace App\Domains\Attendance\Actions;

use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The school accepts or declines a waiting absence note. Accepting turns
 * the student's "absent" marks on those days into "excused", through the
 * correction log for submitted registers (Decision #81).
 */
class ReviewAbsenceNote
{
    public function __construct(
        private readonly CorrectAttendanceRecord $correct,
        private readonly NotifyStudents $notify,
    ) {}

    /**
     * @return int how many absences were excused
     */
    public function handle(AbsenceNote $note, User $by, bool $accept, ?string $reply, bool $notify = true): int
    {
        if (! $note->isPending()) {
            throw ValidationException::withMessages(['note' => __('This note has already been answered.')]);
        }

        $reply = trim((string) $reply);
        if (! $accept && $reply === '') {
            throw ValidationException::withMessages(['review_note' => __('Tell the family why the note is not accepted.')]);
        }

        $excused = DB::transaction(function () use ($note, $by, $accept, $reply) {
            $note->update([
                'status' => $accept ? AbsenceNoteStatus::Approved : AbsenceNoteStatus::Declined,
                'reviewed_by_user_id' => $by->id,
                'reviewed_at' => now(),
                'review_note' => $reply === '' ? null : mb_substr($reply, 0, 500),
            ]);

            return $accept ? $this->excuse($note) : 0;
        });

        if ($notify) {
            $note->loadMissing('student');
            $this->notify->guardians(
                [$note->student_id],
                SchoolNotification::KIND_ATTENDANCE,
                $accept ? 'Absence note accepted' : 'Absence note not accepted',
                ($accept
                    ? "The school accepted the absence note for {$note->dateLabel()}."
                    : "The school did not accept the absence note for {$note->dateLabel()}.")
                    .($reply === '' ? '' : " {$reply}"),
            );
        }

        return $excused;
    }

    /**
     * Turn the student's absences on the note's days into "excused".
     */
    private function excuse(AbsenceNote $note): int
    {
        $records = AttendanceRecord::where('student_id', $note->student_id)
            ->where('status', AttendanceStatus::Absent)
            ->whereHas('session', fn (Builder $q) => $q
                ->whereDate('attendance_date', '>=', $note->starts_on->toDateString())
                ->whereDate('attendance_date', '<=', $note->ends_on->toDateString()))
            ->with('session')
            ->get();

        foreach ($records as $record) {
            if ($record->session->isDraft()) {
                $record->update(['status' => AttendanceStatus::Excused]);
            } else {
                $this->correct->handle($record, AttendanceStatus::Excused, "Absence note #{$note->id} accepted", null, $record->remarks);
            }
        }

        return $records->count();
    }
}
