<?php

namespace App\Domains\Communication;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Models\Conversation;
use App\Domains\Communication\Models\ConversationParticipant;
use App\Domains\Communication\Models\MessageReport;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who may message whom (Decision #68).
 *
 * - Messaging is off until the school turns it on.
 * - A conversation is between one staff member and one verified guardian,
 *   about one student. Students do not take part.
 * - Staff with `messages.send` can write to the guardians of students they
 *   teach this year, or of any student when they also have `students.view`.
 * - Guardians can write to the teachers of their verified children's classes.
 * - Reviewers (`messages.review`) can read a conversation only once one of
 *   its messages has been reported.
 */
class MessagingAccess
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly GuardianAccess $guardians,
    ) {}

    public function enabled(): bool
    {
        return (bool) $this->currentSchool->get()?->setting('messaging_enabled');
    }

    public function isReviewer(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('messages.review');
    }

    public function isStaffSender(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('messages.send');
    }

    /**
     * Whether to show messaging to this user at all.
     */
    public function canUse(): bool
    {
        return $this->enabled() && ($this->isStaffSender() || $this->guardians->isParent() || $this->isReviewer());
    }

    public function staffCanMessageAbout(Student $student): bool
    {
        $membership = $this->currentSchool->membership();

        return $membership !== null && $this->isStaffSender()
            && ($membership->hasPermission('students.view') || $this->teaches($membership, $student));
    }

    /**
     * People this user can start a conversation with: one entry per student
     * and recipient. Optionally only about one student.
     *
     * @return Collection<int, array{student: Student, user: User, detail: string}>
     */
    public function contacts(User $user, ?Student $only = null): Collection
    {
        if (! $this->enabled()) {
            return collect();
        }

        $contacts = collect();

        if ($this->isStaffSender()) {
            $contacts = $contacts->merge($this->guardianContacts($user, $only));
        }

        if ($this->guardians->isParent()) {
            $contacts = $contacts->merge($this->teacherContacts($user, $only));
        }

        return $contacts
            ->reject(fn (array $c) => $c['user']->id === $user->id)
            ->unique(fn (array $c) => $c['student']->id.':'.$c['user']->id)
            ->sortBy(fn (array $c) => [$c['student']->first_name, $c['user']->name])
            ->values();
    }

    public function canStart(User $user, Student $student, User $recipient): bool
    {
        return $this->contacts($user, $student)->contains(fn (array $c) => $c['user']->id === $recipient->id);
    }

    public function canRead(User $user, Conversation $conversation): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $me = $conversation->participant($user);

        if ($me !== null) {
            return ! $me->isGuardian() || $this->guardians->link($user, $conversation->student) !== null;
        }

        return $this->isReviewer()
            && MessageReport::whereIn('message_id', $conversation->messages()->select('id'))->exists();
    }

    public function canReply(User $user, Conversation $conversation): bool
    {
        $me = $conversation->participant($user);

        if (! $this->enabled() || $me === null) {
            return false;
        }

        return $me->isGuardian()
            ? $this->guardians->link($user, $conversation->student) !== null
            : $this->staffCanMessageAbout($conversation->student);
    }

    /**
     * Conversations of this user with a message they have not read.
     */
    public function unreadCount(User $user): int
    {
        if (! $this->canUse()) {
            return 0;
        }

        return ConversationParticipant::where('user_id', $user->id)
            ->whereHas('conversation', fn ($q) => $q->whereNotNull('last_message_at')
                ->where(fn ($q) => $q->whereNull('conversation_participants.last_read_at')
                    ->orWhereColumn('conversations.last_message_at', '>', 'conversation_participants.last_read_at')))
            ->count();
    }

    private function teaches(SchoolMembership $membership, Student $student): bool
    {
        $sections = Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->select('section_id');

        // Teachers of the student's classes, and the section's homeroom teacher (Decision #93).
        return ClassOffering::where('teacher_membership_id', $membership->id)->whereIn('section_id', $sections)->exists()
            || Section::where('homeroom_membership_id', $membership->id)->whereIn('id', $sections)->exists();
    }

    /**
     * @return Collection<int, array{student: Student, user: User, detail: string}>
     */
    private function guardianContacts(User $user, ?Student $only): Collection
    {
        $membership = $this->currentSchool->membership();

        $students = Student::query()
            ->when($only, fn ($q) => $q->whereKey($only->id))
            ->when(! $membership->hasPermission('students.view'), fn ($q) => $q->whereIn('id', Enrollment::where('status', EnrollmentStatus::Active)
                ->where(fn ($q) => $q
                    ->whereIn('section_id', ClassOffering::where('teacher_membership_id', $membership->id)->select('section_id'))
                    ->orWhereIn('section_id', Section::where('homeroom_membership_id', $membership->id)->select('id')))
                ->select('student_id')))
            ->select('id');

        return StudentGuardian::whereNotNull('verified_at')
            ->whereIn('student_id', $students)
            ->whereHas('guardian', fn ($q) => $q->whereIn('user_id', $this->activeMembers(SystemRoles::PARENT)))
            ->with(['student', 'guardian.user'])
            ->get()
            ->map(fn (StudentGuardian $link) => [
                'student' => $link->student,
                'user' => $link->guardian->user,
                'detail' => $link->relationship ?: __('Guardian'),
            ]);
    }

    /**
     * @return Collection<int, array{student: Student, user: User, detail: string}>
     */
    private function teacherContacts(User $user, ?Student $only): Collection
    {
        return $this->guardians->links($user)
            ->when($only, fn (Collection $links) => $links->where('student_id', $only->id))
            ->flatMap(function (StudentGuardian $link) {
                $sections = Enrollment::where('student_id', $link->student_id)->where('status', EnrollmentStatus::Active)->select('section_id');
                $subjects = ClassOffering::whereIn('section_id', $sections)
                    ->whereNotNull('teacher_membership_id')
                    ->with(['subject', 'teacher.user'])
                    ->get()
                    ->groupBy('teacher_membership_id')
                    ->map(fn (Collection $offerings) => ['teacher' => $offerings->first()->teacher, 'detail' => $offerings->pluck('subject.name')->sort()->join(', ')]);

                // The homeroom teacher is listed first (Decision #93).
                $homeroom = Section::whereIn('id', $sections)->whereNotNull('homeroom_membership_id')->with('homeroomTeacher.user')->get()
                    ->mapWithKeys(fn (Section $section) => [$section->homeroom_membership_id => [
                        'teacher' => $section->homeroomTeacher,
                        'detail' => trim(__('Homeroom teacher').(isset($subjects[$section->homeroom_membership_id]) ? ' · '.$subjects[$section->homeroom_membership_id]['detail'] : '')),
                    ]]);

                return $homeroom->union($subjects)
                    ->filter(fn (array $row) => $row['teacher']?->hasPermission('messages.send') && $row['teacher']->user !== null)
                    ->map(fn (array $row) => ['student' => $link->student, 'user' => $row['teacher']->user, 'detail' => $row['detail']])
                    ->values();
            });
    }

    /**
     * Ids of users with an active membership and this role in the school.
     *
     * @return Collection<int, int>
     */
    private function activeMembers(string $roleCode): Collection
    {
        return SchoolMembership::where('membership_status', MembershipStatus::Active)
            ->whereHas('roles', fn ($q) => $q->where('code', $roleCode))
            ->pluck('user_id');
    }
}
