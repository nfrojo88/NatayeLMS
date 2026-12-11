<?php

namespace App\Domains\Assignments\Models;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Enums\SubmissionType;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Assignment extends Model
{
    use Auditable, BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id', 'class_offering_id', 'course_section_id', 'title', 'instructions', 'available_at',
        'due_at', 'max_score', 'submission_type', 'allow_late', 'max_attempts', 'status',
        'published_at', 'created_by_membership_id',
    ];

    protected $attributes = ['status' => 'draft', 'submission_type' => 'text', 'max_attempts' => 1, 'allow_late' => true];

    protected function casts(): array
    {
        return [
            'status' => AssignmentStatus::class,
            'submission_type' => SubmissionType::class,
            'available_at' => 'datetime',
            'due_at' => 'datetime',
            'published_at' => 'datetime',
            'max_score' => 'decimal:2',
            'allow_late' => 'boolean',
            'max_attempts' => 'integer',
        ];
    }

    /**
     * Published and already available.
     */
    public function isAvailable(): bool
    {
        return $this->status === AssignmentStatus::Published
            && ($this->available_at === null || $this->available_at->isPast());
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }

    /**
     * Students the assignment is set for: the selected students, or else
     * everyone actively enrolled in the class's section.
     *
     * @return Collection<int, int>
     */
    public function studentIds(): Collection
    {
        $targets = $this->targets()->pluck('student_id');

        if ($targets->isNotEmpty()) {
            return $targets;
        }

        return Enrollment::where('section_id', $this->offering->section_id)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('student_id');
    }

    public function isFor(int $studentId): bool
    {
        return $this->studentIds()->contains($studentId);
    }

    /**
     * @return BelongsTo<ClassOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /**
     * @return HasMany<AssignmentTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(AssignmentTarget::class);
    }

    /**
     * @return HasMany<AssignmentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'created_by_membership_id');
    }
}
