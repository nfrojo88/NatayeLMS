<?php

namespace App\Domains\Learning;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The class diary (Decision #92): one entry per class and day with the
 * topic covered and any homework, written by whoever teaches the class.
 */
class ClassDiary
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  array{entry_date: string, topic: string, notes?: ?string, homework?: ?string}  $data
     */
    public function save(ClassOffering $offering, array $data, SchoolMembership $by): ClassDiaryEntry
    {
        $school = $this->currentSchool->require();
        $date = CarbonImmutable::parse($data['entry_date'], $school->tz())->startOfDay();
        $today = $school->today();
        $year = $offering->loadMissing('academicYear')->academicYear;

        if ($date->gt($today)) {
            throw ValidationException::withMessages(['entry_date' => __('The diary is for days that have happened. Use homework for what comes next.')]);
        }
        if ($date->lt($today->subDays(ClassDiaryEntry::EDIT_DAYS))) {
            throw ValidationException::withMessages(['entry_date' => __('Entries can be written up to :days days back.', ['days' => ClassDiaryEntry::EDIT_DAYS])]);
        }
        if ($date->toDateString() < $year->start_date->toDateString() || $date->toDateString() > $year->end_date->toDateString()) {
            throw ValidationException::withMessages(['entry_date' => __('The day must be inside the academic year.')]);
        }

        $clean = fn (?string $text) => $text === null || trim($text) === '' ? null : trim($text);

        return ClassDiaryEntry::updateOrCreate(
            ['class_offering_id' => $offering->id, 'entry_date' => $date->toDateString()],
            [
                'topic' => trim($data['topic']),
                'notes' => $clean($data['notes'] ?? null),
                'homework' => $clean($data['homework'] ?? null),
                'written_by_membership_id' => $by->id,
            ],
        );
    }

    /**
     * Recent entries of the student's classes in the current year, newest first.
     *
     * @return Collection<int, ClassDiaryEntry>
     */
    public function forStudent(Student $student): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();
        if ($year === null) {
            return collect();
        }

        $sections = Enrollment::where('student_id', $student->id)
            ->where('academic_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('section_id');

        return ClassDiaryEntry::whereHas('offering', fn ($q) => $q->whereIn('section_id', $sections)->where('academic_year_id', $year->id))
            ->where('entry_date', '>=', $this->currentSchool->require()->today()->subDays(ClassDiaryEntry::SHOW_DAYS)->toDateString())
            ->with(['offering.subject', 'offering.teacher.user'])
            ->orderByDesc('entry_date')
            ->get()
            ->sortBy([['entry_date', 'desc'], ['offering.subject.name', 'asc']])
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public static function json(ClassDiaryEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'date' => $entry->entry_date->toDateString(),
            'subject' => $entry->offering->subject->name,
            'teacher' => $entry->offering->teacher?->user?->name,
            'topic' => $entry->topic,
            'notes' => $entry->notes,
            'homework' => $entry->homework,
        ];
    }
}
