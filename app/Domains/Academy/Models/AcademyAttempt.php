<?php

namespace App\Domains\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One go at a question set by one user.
 */
class AcademyAttempt extends Model
{
    protected $fillable = ['academy_question_set_id', 'user_id', 'started_at', 'deadline_at', 'submitted_at', 'score', 'total'];

    protected $attributes = ['deadline_at' => null, 'submitted_at' => null, 'score' => null];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'deadline_at' => 'datetime', 'submitted_at' => 'datetime', 'score' => 'integer', 'total' => 'integer'];
    }

    public function isFinished(): bool
    {
        return $this->submitted_at !== null;
    }

    public function percent(): int
    {
        return $this->total > 0 ? (int) round(($this->score ?? 0) * 100 / $this->total) : 0;
    }

    /** @return BelongsTo<AcademyQuestionSet, $this> */
    public function set(): BelongsTo
    {
        return $this->belongsTo(AcademyQuestionSet::class, 'academy_question_set_id');
    }

    /** @return HasMany<AcademyAttemptAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(AcademyAttemptAnswer::class);
    }
}
