<?php

namespace App\Domains\Assignments\Models;

use App\Domains\Assignments\Enums\SubmissionStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One attempt by a student. Earlier attempts are kept as versions.
 */
class AssignmentSubmission extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'assignment_id', 'student_id', 'attempt_number', 'text_response', 'submitted_at', 'is_late', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'submitted_at' => 'datetime',
            'is_late' => 'boolean',
            'attempt_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Assignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<SubmissionFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'submission_id');
    }

    /**
     * @return HasOne<AssignmentGrade, $this>
     */
    public function grade(): HasOne
    {
        return $this->hasOne(AssignmentGrade::class, 'submission_id');
    }
}
