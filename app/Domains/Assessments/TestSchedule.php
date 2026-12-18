<?php

namespace App\Domains\Assessments;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Tests and exams with a date (Decision #98). A test appears once its
 * teacher has scheduled it (it is no longer a draft); online quizzes are
 * listed with the student's work instead.
 */
class TestSchedule
{
    /** Students and families see tests this many days ahead. */
    public const DAYS_AHEAD = 21;

    /**
     * @return Builder<Assessment>
     */
    public static function visible(): Builder
    {
        return Assessment::where('status', '!=', AssessmentStatus::Draft)
            ->whereNotNull('scheduled_at')
            ->where(fn (Builder $q) => $q->where('delivery', 'paper')->orWhere('assessment_type', '!=', 'quiz'));
    }

    /**
     * Coming tests in the classes of a student's active sections.
     *
     * @return Collection<int, Assessment>
     */
    public function forStudent(Student $student, School $school): Collection
    {
        $sections = Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->pluck('section_id');
        $from = $school->today()->utc();

        return self::visible()
            ->whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', $sections))
            ->whereBetween('scheduled_at', [$from, $from->addDays(self::DAYS_AHEAD + 1)])
            ->with('offering.subject')
            ->orderBy('scheduled_at')
            ->get();
    }

    /**
     * A section's tests between two local dates, grouped by local date.
     *
     * @return Collection<string, Collection<int, Assessment>>
     */
    public function forSection(Section $section, School $school, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $tz = $school->tz();
        $start = CarbonImmutable::parse($from->toDateString(), $tz)->startOfDay()->utc();
        $end = CarbonImmutable::parse($to->toDateString(), $tz)->endOfDay()->utc();

        return self::visible()
            ->whereHas('offering', fn (Builder $q) => $q->where('section_id', $section->id))
            ->whereBetween('scheduled_at', [$start, $end])
            ->with('offering.subject', 'offering.teacher.user')
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy(fn (Assessment $a) => $school->local($a->scheduled_at, 'Y-m-d'));
    }

    /**
     * Other scheduled tests of the same section on the same local day.
     *
     * @return Collection<int, Assessment>
     */
    public function sameDay(Assessment $assessment, School $school): Collection
    {
        if ($assessment->scheduled_at === null) {
            return collect();
        }

        $sectionId = $assessment->offering->section_id;
        $day = $school->local($assessment->scheduled_at, 'Y-m-d');

        return self::visible()
            ->where('id', '!=', $assessment->id)
            ->whereHas('offering', fn (Builder $q) => $q->where('section_id', $sectionId))
            ->whereBetween('scheduled_at', [$assessment->scheduled_at->copy()->subDay(), $assessment->scheduled_at->copy()->addDay()])
            ->with('offering.subject')
            ->get()
            ->filter(fn (Assessment $a) => $school->local($a->scheduled_at, 'Y-m-d') === $day)
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public static function json(Assessment $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'subject' => $a->offering->subject->name,
            'type' => $a->assessment_type->value,
            'scheduled_at' => $a->scheduled_at->toIso8601String(),
            'max_score' => $a->max_score === null ? null : (float) $a->max_score,
        ];
    }
}
