<?php

namespace App\Domains\People;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\EarlyDeparture;
use App\Domains\People\Models\PickupContact;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Who may collect a student, and students who leave early (Decision #105).
 */
class Pickup
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly Health $health,
        private readonly NotifyStudents $notify,
    ) {}

    /** The same staff who may read health information (#103). */
    public function staffCanView(Student $student): bool
    {
        return $this->health->staffCanView($student);
    }

    /** Staff who manage students, and the student's homeroom teacher. */
    public function canRecordDeparture(Student $student): bool
    {
        $membership = $this->currentSchool->membership();
        if ($membership === null) {
            return false;
        }
        if ($membership->hasPermission('students.manage')) {
            return true;
        }

        return Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)
            ->whereHas('section', fn ($q) => $q->where('homeroom_membership_id', $membership->id))
            ->exists();
    }

    /**
     * Verified guardians allowed to collect the child, primary first.
     *
     * @return Collection<int, StudentGuardian>
     */
    public function guardians(Student $student): Collection
    {
        return StudentGuardian::where('student_id', $student->id)
            ->whereNotNull('verified_at')
            ->where('can_pick_up', true)
            ->with('guardian')
            ->orderByDesc('is_primary')
            ->get();
    }

    /** @return Collection<int, PickupContact> */
    public function contacts(Student $student): Collection
    {
        return PickupContact::where('student_id', $student->id)->with('addedBy')->orderBy('full_name')->get();
    }

    /**
     * @param  array{contact: ?string, other_name: ?string, reason: string, time: ?string}  $data
     */
    public function recordDeparture(Student $student, array $data): EarlyDeparture
    {
        $school = $this->currentSchool->require();
        [$name, $listed] = $this->collector($student, $data);
        $leftAt = filled($data['time'] ?? null) ? $school->parseLocal($school->today()->toDateString().' '.$data['time']) : now();

        $departure = EarlyDeparture::create([
            'student_id' => $student->id,
            'left_at' => $leftAt,
            'collected_by' => $name,
            'on_pickup_list' => $listed,
            'reason' => $data['reason'],
            'recorded_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        $this->notify->guardians(
            [$student->id],
            SchoolNotification::KIND_ATTENDANCE,
            'Left school early',
            "Collected by {$name} at {$school->local($leftAt, 'H:i')}. Reason: {$data['reason']}".($listed ? '' : ' (not on the pickup list)'),
        );

        return $departure;
    }

    /**
     * The chosen person: "g:<link id>" for a guardian, "c:<contact id>" for a
     * pickup contact, or "other" with a name typed in.
     *
     * @return array{0: string, 1: bool}
     */
    private function collector(Student $student, array $data): array
    {
        $choice = (string) ($data['contact'] ?? '');

        if (str_starts_with($choice, 'g:')) {
            $link = $this->guardians($student)->firstWhere('id', (int) substr($choice, 2));
            if ($link !== null) {
                return [$link->guardian->full_name, true];
            }
        }
        if (str_starts_with($choice, 'c:')) {
            $contact = $this->contacts($student)->firstWhere('id', (int) substr($choice, 2));
            if ($contact !== null) {
                return [$contact->full_name, true];
            }
        }

        $name = trim((string) ($data['other_name'] ?? ''));
        if ($choice !== 'other' || $name === '') {
            throw ValidationException::withMessages(['contact' => __('Choose who collected the student.')]);
        }

        return [$name, false];
    }
}
