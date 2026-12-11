<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/**
 * Send one notification to students with an account and, when asked, to
 * their verified guardians who accept notifications.
 */
class NotifyStudents
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  iterable<int>  $studentIds
     */
    public function handle(iterable $studentIds, string $kind, string $title, string $body, string $url, bool $includeGuardians = false): void
    {
        $ids = collect($studentIds)->unique()->values();

        if ($ids->isEmpty()) {
            return;
        }

        $userIds = Student::whereIn('id', $ids)->whereNotNull('user_id')->pluck('user_id');

        if ($includeGuardians) {
            $guardianIds = StudentGuardian::whereIn('student_id', $ids)
                ->whereNotNull('verified_at')
                ->where('can_receive_notifications', true)
                ->pluck('guardian_id');
            $userIds = $userIds->merge(Guardian::whereIn('id', $guardianIds)->whereNotNull('user_id')->pluck('user_id'));
        }

        $school = $this->currentSchool->require();

        Notification::send(
            User::whereIn('id', $userIds->unique())->get(),
            new SchoolNotification($school->id, $school->name, $kind, $title, $body, $url),
        );
    }
}
