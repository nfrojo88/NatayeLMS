<?php

namespace App\Domains\Grading;

use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Enums\YearEndOutcome;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\Tenancy\Models\School;
use Illuminate\Support\Collection;

/**
 * Yearly results for a section (Decision #96): each term's average of
 * published subject results (the report card average) and the yearly
 * average, the mean of the term averages. The suggested outcome is
 * "promoted" when every term has results and the yearly average reaches
 * the school's pass mark; staff decide.
 */
class YearResults
{
    public const DEFAULT_PASS_MARK = 50;

    public static function passMark(School $school): float
    {
        return (float) $school->setting('pass_mark', self::DEFAULT_PASS_MARK);
    }

    /**
     * @param  iterable<int>|null  $studentIds  defaults to the section's active students
     * @return array{terms: Collection<int, Term>, rows: Collection<int, array{terms: array<int, float|null>, average: float|null, complete: bool, suggested: YearEndOutcome|null}>}
     */
    public function forSection(Section $section, float $passMark, ?iterable $studentIds = null): array
    {
        $terms = Term::where('academic_year_id', $section->academic_year_id)->orderBy('start_date')->get();
        $studentIds = collect($studentIds ?? $section->activeEnrollments()->pluck('student_id'))->unique()->values();

        $averages = StudentSubjectResult::whereIn('student_id', $studentIds)
            ->whereIn('term_id', $terms->pluck('id'))
            ->where('status', ResultStatus::Published)
            ->get(['student_id', 'term_id', 'percentage'])
            ->groupBy(['student_id', 'term_id'])
            ->map(fn (Collection $byTerm) => $byTerm->map(fn (Collection $r) => round((float) $r->avg(fn ($x) => (float) $x->percentage), 2)));

        $rows = $studentIds->mapWithKeys(function (int $studentId) use ($terms, $averages, $passMark) {
            $byTerm = $terms->mapWithKeys(fn (Term $t) => [$t->id => $averages->get($studentId)?->get($t->id)])->all();
            $known = collect($byTerm)->filter(fn ($v) => $v !== null);
            $average = $known->isEmpty() ? null : round((float) $known->avg(), 2);
            $complete = $terms->isNotEmpty() && $known->count() === $terms->count();

            return [$studentId => [
                'terms' => $byTerm,
                'average' => $average,
                'complete' => $complete,
                'suggested' => ! $complete || $average === null ? null
                    : ($average >= $passMark ? YearEndOutcome::Promoted : YearEndOutcome::Repeats),
            ]];
        });

        return ['terms' => $terms, 'rows' => $rows];
    }
}
