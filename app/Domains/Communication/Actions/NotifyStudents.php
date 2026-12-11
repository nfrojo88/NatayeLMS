<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Send one notification to students with an account and, when asked, to
 * their verified guardians who accept notifications. Guardians only get
 * grade and coursework news when their link allows academic access, and
 * their notification names the child and opens the parent portal.
 */
class NotifyStudents
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  iterable<int>  $studentIds
     */
    public function handle(
        iterable $studentIds,
        string $kind,
        string $title,
        string $body,
        string $url,
        bool $includeGuardians = false,
        ?string $guardianBody = null,
    ): void {
        $ids = collect($studentIds)->unique()->values();

        if ($ids->isEmpty()) {
            return;
        }

        $school = $this->currentSchool->require();
        $users = User::whereIn('id', Student::whereIn('id', $ids)->whereNotNull('user_id')->pluck('user_id'))->get();

        if ($users->isNotEmpty()) {
            Notification::send($users, new SchoolNotification($school->id, $school->name, $kind, $title, $body, $url));
        }

        if ($includeGuardians) {
            $this->guardians($ids, $kind, $title, $guardianBody ?? $body);
        }
    }

    /**
     * Notify only the guardians, one notification per child.
     *
     * @param  iterable<int>  $studentIds
     */
    public function guardians(iterable $studentIds, string $kind, string $title, string $body): void
    {
        $school = $this->currentSchool->require();

        $links = StudentGuardian::whereIn('student_id', collect($studentIds)->unique())
            ->whereNotNull('verified_at')
            ->where('can_receive_notifications', true)
            ->when(in_array($kind, SchoolNotification::ACADEMIC_KINDS, true), fn ($q) => $q->where('can_view_academic', true))
            ->whereHas('guardian', fn ($q) => $q->whereNotNull('user_id'))
            ->with(['guardian', 'student'])
            ->get();

        $links->groupBy('student_id')->each(function (Collection $studentLinks) use ($school, $kind, $title, $body) {
            $student = $studentLinks->first()->student;
            $users = User::whereIn('id', $studentLinks->pluck('guardian.user_id')->unique())->get();

            Notification::send($users, new SchoolNotification(
                $school->id,
                $school->name,
                $kind,
                "{$student->first_name}: {$title}",
                $body,
                route('family.show', $student->id),
            ));
        });
    }
}
