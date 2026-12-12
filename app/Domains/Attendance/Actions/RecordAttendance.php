<?php

namespace App\Domains\Attendance\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Save the marks for one class on one date as a draft, or submit them.
 *
 * Every student actively enrolled in the class's section needs a status.
 * Once submitted, the teacher can no longer change the marks: changes go
 * through CorrectAttendanceRecord with a reason.
 */
class RecordAttendance
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    /**
     * @param  array<int|string, array{status?: string|null, minutes_late?: int|string|null, remarks?: string|null}>  $marks  keyed by student id
     */
    public function handle(ClassOffering $offering, CarbonInterface $date, array $marks, bool $submit): AttendanceSession
    {
        $school = $this->currentSchool->require();
        $year = $offering->academicYear;

        if ($date->toDateString() > $school->today()->toDateString()) {
            throw ValidationException::withMessages(['attendance_date' => __('Attendance cannot be taken for a future date.')]);
        }

        if ($date->lt($year->start_date) || $date->gt($year->end_date)) {
            throw ValidationException::withMessages(['attendance_date' => __('The date must be within the :year academic year.', ['year' => $year->name])]);
        }

        // No registers on holidays and closures (Decision #75); a register started
        // before the day was marked can still be finished.
        $noClasses = SchoolEvent::noClassesOn($date);
        if ($noClasses !== null && ! AttendanceSession::where('class_offering_id', $offering->id)->whereDate('attendance_date', $date)->exists()) {
            throw ValidationException::withMessages(['attendance_date' => __('There are no classes on this day (:event). Attendance is not taken.', ['event' => $noClasses->title])]);
        }

        $roster = self::roster($offering);

        if ($roster->isEmpty()) {
            throw ValidationException::withMessages(['marks' => __('No students are enrolled in this class.')]);
        }

        $rows = $this->validateMarks($roster, $marks);

        // An accepted absence note makes "absent" on that day "excused" (Decision #81).
        $notes = AbsenceNote::onDay($roster, $date)->where('status', AbsenceNoteStatus::Approved);
        foreach ($notes as $studentId => $note) {
            if (isset($rows[$studentId]) && $rows[$studentId]['status'] === AttendanceStatus::Absent) {
                $rows[$studentId]['status'] = AttendanceStatus::Excused;
                $rows[$studentId]['remarks'] ??= mb_substr(__('Absence note: :reason', ['reason' => $note->reason->label()]), 0, 255);
            }
        }
        $membershipId = $this->currentSchool->membership()?->id;

        $session = DB::transaction(function () use ($offering, $date, $rows, $submit, $membershipId) {
            $session = AttendanceSession::where('class_offering_id', $offering->id)
                ->whereDate('attendance_date', $date)
                ->where('session_label', '')
                ->lockForUpdate()
                ->first()
                ?? AttendanceSession::create([
                    'academic_year_id' => $offering->academic_year_id,
                    'class_offering_id' => $offering->id,
                    'attendance_date' => $date->toDateString(),
                    'recorded_by_membership_id' => $membershipId,
                ]);

            if (! $session->isDraft()) {
                throw ValidationException::withMessages(['marks' => __('This attendance has already been submitted. Ask an approver to correct it.')]);
            }

            foreach ($rows as $studentId => $row) {
                AttendanceRecord::updateOrCreate(
                    ['attendance_session_id' => $session->id, 'student_id' => $studentId],
                    $row + ['marked_by_membership_id' => $membershipId],
                );
            }

            $session->fill(['recorded_by_membership_id' => $membershipId]);

            if ($submit) {
                $session->fill(['status' => AttendanceSessionStatus::Submitted, 'submitted_at' => now()]);
            }

            $session->save();

            return $session;
        });

        if ($submit) {
            $this->notifyAbsences($offering, $session);
        }

        return $session;
    }

    /**
     * Tell guardians when their child was marked absent.
     */
    private function notifyAbsences(ClassOffering $offering, AttendanceSession $session): void
    {
        $absent = AttendanceRecord::where('attendance_session_id', $session->id)
            ->where('status', AttendanceStatus::Absent)
            ->pluck('student_id');

        if ($absent->isEmpty()) {
            return;
        }

        $offering->loadMissing('subject');
        $date = $session->attendance_date->format('D, M j');

        $this->notify->guardians(
            $absent,
            SchoolNotification::KIND_ATTENDANCE,
            "Absent from {$offering->subject->name}",
            "Marked absent from {$offering->subject->name} on {$date}. Please contact the school if this is unexpected.",
        );
    }

    /**
     * Ids of students actively enrolled in the offering's section.
     *
     * @return Collection<int, int>
     */
    public static function roster(ClassOffering $offering): Collection
    {
        return Enrollment::where('section_id', $offering->section_id)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('student_id');
    }

    /**
     * @param  Collection<int, int>  $roster
     * @param  array<int|string, array<string, mixed>>  $marks
     * @return array<int, array{status: AttendanceStatus, minutes_late: int|null, remarks: string|null}>
     */
    private function validateMarks(Collection $roster, array $marks): array
    {
        $rows = [];
        $errors = [];

        foreach ($roster as $studentId) {
            $mark = $marks[$studentId] ?? [];
            $status = AttendanceStatus::tryFrom((string) ($mark['status'] ?? ''));

            if ($status === null) {
                $errors["marks.{$studentId}.status"] = 'Choose a status for every student.';

                continue;
            }

            $minutes = $mark['minutes_late'] ?? null;
            $minutes = $status === AttendanceStatus::Late && $minutes !== null && $minutes !== '' ? (int) $minutes : null;

            if ($minutes !== null && ($minutes < 0 || $minutes > 600)) {
                $errors["marks.{$studentId}.minutes_late"] = 'Minutes late must be between 0 and 600.';

                continue;
            }

            $remarks = trim((string) ($mark['remarks'] ?? ''));

            $rows[$studentId] = [
                'status' => $status,
                'minutes_late' => $minutes,
                'remarks' => $remarks === '' ? null : mb_substr($remarks, 0, 255),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }
}
