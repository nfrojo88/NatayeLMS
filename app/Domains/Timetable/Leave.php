<?php

namespace App\Domains\Timetable;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Enums\LeaveStatus;
use App\Domains\Timetable\Models\LeaveRequest;
use App\Domains\Timetable\Models\StaffAbsence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Asking for leave and answering requests (Decision #109).
 */
class Leave
{
    /** How far back a request may start (illness reported on return). */
    public const DAYS_BACK = 7;

    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly Cover $cover,
    ) {}

    public function canApprove(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('leave.approve');
    }

    /**
     * @param  array{starts_on: string, ends_on: string, reason: string, note: ?string}  $data
     */
    public function request(SchoolMembership $membership, array $data): LeaveRequest
    {
        $this->checkDays($membership, $data['starts_on'], $data['ends_on']);

        if (LeaveRequest::where('membership_id', $membership->id)->whereIn('status', [LeaveStatus::Pending, LeaveStatus::Approved])
            ->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists()) {
            throw ValidationException::withMessages(['starts_on' => __('You already asked for leave on some of these days.')]);
        }

        return LeaveRequest::create(['membership_id' => $membership->id] + $data);
    }

    public function approve(LeaveRequest $leave, ?string $note): void
    {
        $this->checkCanDecide($leave);

        DB::transaction(function () use ($leave, $note) {
            $absenceId = null;
            $leave->loadMissing('membership');
            // Teachers' approved leave goes to the cover planner (#102).
            if ($leave->membership->hasRole(SystemRoles::TEACHER)) {
                if (StaffAbsence::where('membership_id', $leave->membership_id)
                    ->whereDate('starts_on', '<=', $leave->ends_on->toDateString())->whereDate('ends_on', '>=', $leave->starts_on->toDateString())->exists()) {
                    throw ValidationException::withMessages(['leave' => __('An absence is already recorded for this teacher on some of these days. Change it under Cover lessons first.')]);
                }
                $absenceId = StaffAbsence::create([
                    'membership_id' => $leave->membership_id,
                    'starts_on' => $leave->starts_on->toDateString(),
                    'ends_on' => $leave->ends_on->toDateString(),
                    'reason' => $leave->reason,
                    'note' => $leave->note,
                    'recorded_by_membership_id' => $this->currentSchool->membership()->id,
                ])->id;
            }
            $this->decide($leave, LeaveStatus::Approved, $note, $absenceId);
        });

        $this->tell($leave, 'Leave approved', "Your leave from {$leave->starts_on->format('M j')} to {$leave->ends_on->format('M j')} was approved.");
    }

    public function decline(LeaveRequest $leave, string $note): void
    {
        $this->checkCanDecide($leave);
        $this->decide($leave, LeaveStatus::Declined, $note, null);
        $this->tell($leave, 'Leave declined', "Your leave from {$leave->starts_on->format('M j')} to {$leave->ends_on->format('M j')} was declined: {$note}");
    }

    /** Lessons the teacher would miss, for the approver. */
    public function missedLessons(LeaveRequest $leave): int
    {
        return $this->cover->missedPeriods(new StaffAbsence([
            'membership_id' => $leave->membership_id,
            'starts_on' => $leave->starts_on->toDateString(),
            'ends_on' => $leave->ends_on->toDateString(),
        ]))->count();
    }

    private function checkDays(SchoolMembership $membership, string $start, string $end): void
    {
        $today = $this->currentSchool->require()->today();
        if ($start < $today->subDays(self::DAYS_BACK)->toDateString()) {
            throw ValidationException::withMessages(['starts_on' => __('Leave can start at most :days days ago.', ['days' => self::DAYS_BACK])]);
        }
        if (CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) >= StaffAbsence::MAX_DAYS) {
            throw ValidationException::withMessages(['ends_on' => __('A request can be at most :days days. Ask for longer leave in parts.', ['days' => StaffAbsence::MAX_DAYS])]);
        }
    }

    private function checkCanDecide(LeaveRequest $leave): void
    {
        abort_unless($this->canApprove(), 403);
        // Nobody answers their own request.
        abort_if($leave->membership_id === $this->currentSchool->membership()->id, 403);
        if ($leave->status !== LeaveStatus::Pending) {
            throw ValidationException::withMessages(['leave' => __('This request has already been answered.')]);
        }
    }

    private function decide(LeaveRequest $leave, LeaveStatus $status, ?string $note, ?int $absenceId): void
    {
        $leave->update([
            'status' => $status,
            'decided_by_membership_id' => $this->currentSchool->membership()->id,
            'decided_at' => now(),
            'decision_note' => $note,
            'staff_absence_id' => $absenceId,
        ]);
    }

    private function tell(LeaveRequest $leave, string $title, string $body): void
    {
        $school = $this->currentSchool->require();
        $leave->loadMissing('membership.user');
        $leave->membership->user?->notify(new SchoolNotification($school->id, $school->name, SchoolNotification::KIND_LEAVE, $title, $body, route('school.leave.index')));
    }
}
