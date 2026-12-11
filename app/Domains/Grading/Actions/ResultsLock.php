<?php

namespace App\Domains\Grading\Actions;

use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\StudentSubjectResult;

/**
 * Once a class's term results are approved or published, its marks are
 * locked; only CorrectMark (with a reason) can change them.
 */
final class ResultsLock
{
    public static function isLocked(int $offeringId, int $termId): bool
    {
        return StudentSubjectResult::where('class_offering_id', $offeringId)
            ->where('term_id', $termId)
            ->whereIn('status', [ResultStatus::Approved, ResultStatus::Published])
            ->exists();
    }
}
