<?php

namespace App\Domains\Grading;

use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\StudentSubjectResult;
use Illuminate\Support\Collection;

/**
 * Rank in class for a term (Decision #95): the section's active students
 * ordered by the average of their published subject results, the same
 * average the report card shows. Equal averages share a rank (1, 2, 2, 4);
 * students without published results are not ranked.
 */
class SectionRanking
{
    /**
     * @return Collection<int, array{average: float, rank: int}> keyed by student id
     */
    public function forTerm(Section $section, Term $term): Collection
    {
        $studentIds = $section->activeEnrollments()->pluck('student_id')->unique();

        $averages = StudentSubjectResult::whereIn('student_id', $studentIds)
            ->where('term_id', $term->id)
            ->where('status', ResultStatus::Published)
            ->get(['student_id', 'percentage'])
            ->groupBy('student_id')
            ->map(fn (Collection $results) => round((float) $results->avg(fn ($r) => (float) $r->percentage), 2))
            ->sortDesc();

        $ranks = collect();
        $position = 0;
        $previous = null;
        $rank = 0;

        foreach ($averages as $studentId => $average) {
            $position++;
            if ($previous === null || $average < $previous) {
                $rank = $position;
            }
            $previous = $average;
            $ranks->put($studentId, ['average' => $average, 'rank' => $rank]);
        }

        return $ranks;
    }
}
