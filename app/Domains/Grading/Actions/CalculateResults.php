<?php

namespace App\Domains\Grading\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\GradingScale;
use App\Domains\Grading\Models\StudentSubjectResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Term result per student for one class: the weighted average of the class's
 * final (graded or published) assessments in the term. An absent or missing
 * mark counts as 0. The grade label comes from the school's default scale.
 */
class CalculateResults
{
    /**
     * @return array{calculated: int, skipped_assessments: int}
     */
    public function handle(ClassOffering $offering, Term $term): array
    {
        if (ResultsLock::isLocked($offering->id, $term->id)) {
            throw ValidationException::withMessages(['results' => __('These results are approved; return them to draft first.')]);
        }

        $assessments = $this->finalAssessments($offering->id, $term->id);

        if ($assessments->isEmpty()) {
            throw ValidationException::withMessages(['results' => __('There are no graded assessments for this class in this term.')]);
        }

        if ((float) $assessments->sum('weight') <= 0) {
            throw ValidationException::withMessages(['results' => __('The assessments have no weight.')]);
        }

        $roster = RecordAttendance::roster($offering);
        $marks = AssessmentMark::whereIn('assessment_id', $assessments->pluck('id'))->get()->groupBy('student_id');
        $scale = GradingScale::default();

        DB::transaction(function () use ($offering, $term, $roster, $assessments, $marks, $scale) {
            // Students no longer in the class lose their draft result.
            StudentSubjectResult::where('class_offering_id', $offering->id)
                ->where('term_id', $term->id)
                ->whereNotIn('student_id', $roster)
                ->delete();

            foreach ($roster as $studentId) {
                StudentSubjectResult::updateOrCreate(
                    ['student_id' => $studentId, 'class_offering_id' => $offering->id, 'term_id' => $term->id],
                    $this->figures($assessments, $marks->get($studentId, collect()), $scale) + ['status' => ResultStatus::Draft],
                );
            }
        });

        $skipped = Assessment::where('class_offering_id', $offering->id)
            ->where('term_id', $term->id)
            ->whereNotIn('status', [AssessmentStatus::Graded, AssessmentStatus::Published])
            ->count();

        return ['calculated' => $roster->count(), 'skipped_assessments' => $skipped];
    }

    /**
     * Recalculate one result after a mark correction, keeping its status.
     */
    public function recalculate(StudentSubjectResult $result): StudentSubjectResult
    {
        $assessments = $this->finalAssessments($result->class_offering_id, $result->term_id);
        $marks = AssessmentMark::whereIn('assessment_id', $assessments->pluck('id'))
            ->where('student_id', $result->student_id)
            ->get();

        $result->update($this->figures($assessments, $marks, GradingScale::default()));

        return $result;
    }

    /**
     * @param  Collection<int, Assessment>  $assessments
     * @param  Collection<int, AssessmentMark>  $marks
     * @return array{raw_score: float, maximum_score: float, percentage: float, grade_label: string|null, calculated_at: Carbon}
     */
    private function figures(Collection $assessments, Collection $marks, ?GradingScale $scale): array
    {
        $byAssessment = $marks->keyBy('assessment_id');
        $raw = 0.0;
        $maximum = 0.0;

        foreach ($assessments as $assessment) {
            $weight = (float) $assessment->weight;
            $max = (float) $assessment->max_score;
            $mark = $byAssessment->get($assessment->id);
            $score = $mark === null || $mark->is_absent ? 0.0 : (float) $mark->score;

            $maximum += $weight;
            $raw += $max > 0 ? $weight * $score / $max : 0.0;
        }

        $percentage = $maximum > 0 ? round($raw / $maximum * 100, 2) : 0.0;

        return [
            'raw_score' => round($raw, 2),
            'maximum_score' => round($maximum, 2),
            'percentage' => $percentage,
            'grade_label' => $scale?->bandFor($percentage)?->label,
            'calculated_at' => now(),
        ];
    }

    /**
     * @return Collection<int, Assessment>
     */
    private function finalAssessments(int $offeringId, int $termId): Collection
    {
        return Assessment::where('class_offering_id', $offeringId)
            ->where('term_id', $termId)
            ->whereIn('status', [AssessmentStatus::Graded, AssessmentStatus::Published])
            ->get();
    }
}
