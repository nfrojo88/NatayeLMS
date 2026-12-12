<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Grading\Actions\ResultsLock;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bulk mark entry (one grid per class). Rows left empty stay unmarked;
 * "absent" counts as 0 in results. Final marks go through CorrectMark.
 */
class RecordMarks
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  array<int|string, array{score?: string|float|null, absent?: bool|string|null, remark?: string|null}>  $rows  keyed by student id
     */
    public function handle(Assessment $assessment, array $rows): int
    {
        if ($assessment->status->isFinal()) {
            throw ValidationException::withMessages(['marks' => __('Marks are final. Reopen the assessment, or ask for a correction.')]);
        }

        if (ResultsLock::isLocked($assessment->class_offering_id, $assessment->term_id)) {
            throw ValidationException::withMessages(['marks' => __('Results for this term are already approved.')]);
        }

        $roster = RecordAttendance::roster($assessment->offering)->flip();
        $max = (float) $assessment->max_score;
        $errors = [];
        $clean = [];

        foreach ($rows as $studentId => $row) {
            if (! $roster->has((int) $studentId)) {
                continue;
            }

            $absent = filter_var($row['absent'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $score = $row['score'] ?? null;
            $score = $score === null || $score === '' ? null : $score;

            if ($score !== null && (! is_numeric($score) || (float) $score < 0 || (float) $score > $max)) {
                $errors["marks.{$studentId}.score"] = "Enter a score from 0 to {$max}.";

                continue;
            }

            if ($score === null && ! $absent) {
                continue;
            }

            $clean[(int) $studentId] = [
                'score' => $absent ? null : (float) $score,
                'is_absent' => $absent,
                'remark' => isset($row['remark']) && trim((string) $row['remark']) !== '' ? mb_substr(trim((string) $row['remark']), 0, 255) : null,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $membershipId = $this->currentSchool->membership()?->id;

        DB::transaction(function () use ($assessment, $clean, $membershipId) {
            foreach ($clean as $studentId => $values) {
                AssessmentMark::updateOrCreate(
                    ['assessment_id' => $assessment->id, 'student_id' => $studentId],
                    $values + ['entered_by_membership_id' => $membershipId],
                );
            }
        });

        return count($clean);
    }
}
