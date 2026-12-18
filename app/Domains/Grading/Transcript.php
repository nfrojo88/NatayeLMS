<?php

namespace App\Domains\Grading;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Term;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\Grading\Models\YearEndDecision;
use App\Domains\People\Models\Student;
use Illuminate\Support\Collection;

/**
 * A student's academic record across all years (Decision #97): published
 * subject results per term, term and yearly averages (as on report cards
 * and year-end results), conduct and the year-end decision.
 */
class Transcript
{
    /**
     * @return Collection<int, array{year: AcademicYear, section: ?string, terms: Collection<int, Term>, subjects: Collection<int, array{name: string, terms: array<int, array{percentage: float, grade: ?string}|null>, average: float|null}>, termAverages: array<int, float|null>, conduct: array<int, ?string>, average: float|null, decision: ?YearEndDecision}>
     */
    public function for(Student $student): Collection
    {
        $results = StudentSubjectResult::where('student_id', $student->id)
            ->where('status', ResultStatus::Published)
            ->with('offering.subject')
            ->get();

        $enrollments = Enrollment::where('student_id', $student->id)->with('section.grade')->orderBy('id')->get()->groupBy('academic_year_id');
        $termIds = $results->pluck('term_id')->unique();
        $yearIds = $enrollments->keys()
            ->merge(Term::whereIn('id', $termIds)->pluck('academic_year_id'))
            ->unique();

        $years = AcademicYear::whereIn('id', $yearIds)->with(['terms' => fn ($q) => $q->orderBy('start_date')])->orderBy('start_date')->get();
        $comments = ReportCardComment::where('student_id', $student->id)->get()->keyBy('term_id');
        $decisions = YearEndDecision::where('student_id', $student->id)->get()->keyBy('academic_year_id');

        return $years->map(function (AcademicYear $year) use ($results, $enrollments, $comments, $decisions) {
            $terms = $year->terms;
            $yearResults = $results->whereIn('term_id', $terms->pluck('id'));

            $subjects = $yearResults->groupBy(fn ($r) => $r->offering->subject->name)
                ->map(function (Collection $rows, string $name) use ($terms) {
                    $byTerm = $terms->mapWithKeys(function (Term $t) use ($rows) {
                        $r = $rows->firstWhere('term_id', $t->id);

                        return [$t->id => $r === null ? null : ['percentage' => (float) $r->percentage, 'grade' => $r->grade_label]];
                    })->all();
                    $known = collect($byTerm)->filter();

                    return [
                        'name' => $name,
                        'terms' => $byTerm,
                        'average' => $known->isEmpty() ? null : round((float) $known->avg('percentage'), 2),
                    ];
                })
                ->sortKeys()
                ->values();

            $termAverages = $terms->mapWithKeys(function (Term $t) use ($yearResults) {
                $inTerm = $yearResults->where('term_id', $t->id);

                return [$t->id => $inTerm->isEmpty() ? null : round((float) $inTerm->avg(fn ($r) => (float) $r->percentage), 2)];
            })->all();
            $knownTerms = collect($termAverages)->filter(fn ($v) => $v !== null);

            return [
                'year' => $year,
                'section' => $enrollments->get($year->id)?->last()?->section?->label(),
                'terms' => $terms,
                'subjects' => $subjects,
                'termAverages' => $termAverages,
                'conduct' => $terms->mapWithKeys(fn (Term $t) => [$t->id => $comments->get($t->id)?->conduct?->value])->all(),
                'average' => $knownTerms->isEmpty() ? null : round((float) $knownTerms->avg(), 2),
                'decision' => $decisions->get($year->id),
            ];
        })->values();
    }
}
