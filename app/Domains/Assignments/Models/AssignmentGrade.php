<?php

namespace App\Domains\Assignments\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Students and parents see the score and feedback only after released_at.
 */
class AssignmentGrade extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'submission_id', 'grader_membership_id', 'score', 'feedback', 'graded_at', 'released_at'];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'graded_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }

    /**
     * @return BelongsTo<AssignmentSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'submission_id');
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'grader_membership_id');
    }
}
