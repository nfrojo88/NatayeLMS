<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Audit\AuditLogger;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Change a final mark (results.approve only). The reason is kept in the
 * audit log, and the student's term result is recalculated, keeping its
 * status (Build Plan, Phase 4: corrections after publish).
 */
class CorrectMark
{
    public function __construct(
        private readonly CalculateResults $calculate,
        private readonly AuditLogger $audit,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function handle(Assessment $assessment, Student $student, ?float $score, bool $absent, string $reason): AssessmentMark
    {
        if (! $assessment->status->isFinal()) {
            throw ValidationException::withMessages(['score' => __('This assessment is not final; edit the marks directly.')]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => __('Give a reason for the correction.')]);
        }

        $max = (float) $assessment->max_score;
        if (! $absent && ($score === null || $score < 0 || $score > $max)) {
            throw ValidationException::withMessages(['score' => __('Enter a score from 0 to :max.', ['max' => $max])]);
        }

        return DB::transaction(function () use ($assessment, $student, $score, $absent, $reason) {
            $mark = AssessmentMark::firstOrNew(['assessment_id' => $assessment->id, 'student_id' => $student->id]);
            $old = ['score' => $mark->score, 'is_absent' => $mark->is_absent];

            $mark->fill([
                'score' => $absent ? null : $score,
                'is_absent' => $absent,
                'entered_by_membership_id' => $this->currentSchool->membership()?->id,
            ])->save();

            $this->audit->record('assessment_marks.corrected', $mark, $old, [
                'score' => $mark->score, 'is_absent' => $mark->is_absent, 'reason' => trim($reason),
            ]);

            $result = StudentSubjectResult::where('student_id', $student->id)
                ->where('class_offering_id', $assessment->class_offering_id)
                ->where('term_id', $assessment->term_id)
                ->first();

            if ($result !== null) {
                $before = $result->only(['percentage', 'grade_label']);
                $this->calculate->recalculate($result);
                $this->audit->record('student_subject_results.corrected', $result, $before, $result->only(['percentage', 'grade_label']) + ['reason' => trim($reason)]);
            }

            return $mark;
        });
    }
}
