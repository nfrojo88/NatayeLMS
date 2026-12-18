<?php

namespace App\Domains\People;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Enums\BehaviourKind;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Behaviour notes (Decision #101): who may read and write them, saving one,
 * and the praise / concern counts that help with the conduct grade.
 */
class Behaviour
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public function managesAll(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('behaviour.manage');
    }

    /**
     * Teachers of the student's current section (any subject) and its
     * homeroom teacher may write; so may staff with behaviour.manage.
     */
    public function canRecord(Student $student): bool
    {
        return $this->managesAll() || $this->teachesStudent($student);
    }

    /** Whether the current member teaches a class of the student's current section, or is its homeroom teacher. */
    public function teachesStudent(Student $student): bool
    {
        $section = $this->currentSection($student);

        return $section !== null && $this->teachesSection($section);
    }

    public function canView(Student $student): bool
    {
        return $this->canRecord($student) || (bool) $this->currentSchool->membership()?->hasPermission('students.view');
    }

    /** Write notes from a class page: its teacher, the homeroom teacher, or behaviour.manage. */
    public function canRecordFor(ClassOffering $offering): bool
    {
        $membership = $this->currentSchool->membership();
        $offering->loadMissing('section');

        return $this->managesAll()
            || ($membership !== null && $offering->teacher_membership_id === $membership->id)
            || ($membership !== null && $offering->section?->homeroom_membership_id === $membership->id);
    }

    public function canRemove(BehaviourNote $note): bool
    {
        if ($this->managesAll()) {
            return true;
        }

        $membership = $this->currentSchool->membership();

        return $membership !== null
            && $note->written_by_membership_id === $membership->id
            && $note->created_at->gte(now()->subDays(BehaviourNote::EDIT_DAYS));
    }

    /**
     * @param  array{kind: string, category: string, noted_on: string, note: string, shared_with_family?: bool}  $data
     */
    public function record(Student $student, array $data, ?ClassOffering $offering = null): BehaviourNote
    {
        $membership = $this->currentSchool->membership();
        $enrollment = $this->activeEnrollment($student);

        $note = BehaviourNote::create([
            'student_id' => $student->id,
            'academic_year_id' => $enrollment?->academic_year_id,
            'class_offering_id' => $offering?->id,
            'kind' => $data['kind'],
            'category' => $data['category'],
            'noted_on' => $data['noted_on'],
            'note' => $data['note'],
            'shared_with_family' => (bool) ($data['shared_with_family'] ?? false),
            'written_by_membership_id' => $membership?->id,
        ]);

        if ($note->shared_with_family) {
            $author = $membership?->loadMissing('user')->user?->name ?? __('Your school', [], 'en');
            $title = $note->kind === BehaviourKind::Praise
                ? "Praise from {$author}"
                : "A note from {$author}";

            $this->notify->handle(
                [$student->id],
                SchoolNotification::KIND_BEHAVIOUR,
                $title,
                $note->category->label('en').': '.$note->note,
                route('learn.behaviour'),
                includeGuardians: true,
            );
        }

        return $note;
    }

    /**
     * Praise and concern counts per student between two days.
     *
     * @param  iterable<int>  $studentIds
     * @return Collection<int, array{praise: int, concern: int}>
     */
    public function counts(iterable $studentIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return BehaviourNote::whereIn('student_id', collect($studentIds))
            ->whereBetween('noted_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('student_id, kind, count(*) as total')
            ->groupBy('student_id', 'kind')
            ->toBase()
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $rows) => [
                'praise' => (int) ($rows->firstWhere('kind', BehaviourKind::Praise->value)->total ?? 0),
                'concern' => (int) ($rows->firstWhere('kind', BehaviourKind::Concern->value)->total ?? 0),
            ]);
    }

    private function teachesSection(Section $section): bool
    {
        $membership = $this->currentSchool->membership();

        return $membership !== null && (
            $section->homeroom_membership_id === $membership->id
            || ClassOffering::where('section_id', $section->id)->where('teacher_membership_id', $membership->id)->exists()
        );
    }

    private function activeEnrollment(Student $student): ?Enrollment
    {
        return Enrollment::where('student_id', $student->id)
            ->where('status', EnrollmentStatus::Active)
            ->latest('enrollment_date')
            ->with('section')
            ->first();
    }

    private function currentSection(Student $student): ?Section
    {
        return $this->activeEnrollment($student)?->section;
    }
}
