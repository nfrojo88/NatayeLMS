<?php

namespace App\Domains\Assessments\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Enums\AssessmentDelivery;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\AssessmentType;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assessment extends Model
{
    use Auditable, BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id', 'class_offering_id', 'term_id', 'title', 'assessment_type', 'delivery', 'max_score',
        'weight', 'scheduled_at', 'closes_at', 'status', 'created_by_membership_id',
        'time_limit_minutes', 'shuffle_questions', 'reveal_answers', 'published_at',
    ];

    protected $attributes = ['status' => 'draft', 'delivery' => 'paper', 'shuffle_questions' => false, 'reveal_answers' => true];

    protected function casts(): array
    {
        return [
            'assessment_type' => AssessmentType::class,
            'delivery' => AssessmentDelivery::class,
            'status' => AssessmentStatus::class,
            'max_score' => 'decimal:2',
            'reminded_at' => 'datetime',
            'weight' => 'decimal:2',
            'scheduled_at' => 'datetime',
            'closes_at' => 'datetime',
            'published_at' => 'datetime',
            'time_limit_minutes' => 'integer',
            'shuffle_questions' => 'boolean',
            'reveal_answers' => 'boolean',
        ];
    }

    public function isOnline(): bool
    {
        return $this->delivery === AssessmentDelivery::Online;
    }

    /**
     * An online quiz students can take now.
     */
    public function isOpen(): bool
    {
        return $this->isOnline()
            && $this->status === AssessmentStatus::Scheduled
            && ($this->scheduled_at === null || $this->scheduled_at->isPast())
            && ($this->closes_at === null || $this->closes_at->isFuture());
    }

    /**
     * @return BelongsTo<ClassOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return HasMany<AssessmentQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('sequence')->orderBy('id');
    }

    /**
     * @return HasMany<AssessmentAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    /**
     * @return HasMany<AssessmentMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(AssessmentMark::class);
    }
}
