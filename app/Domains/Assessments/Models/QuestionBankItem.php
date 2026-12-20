<?php

namespace App\Domains\Assessments\Models;

use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Subject;
use App\Domains\Assessments\Concerns\HasAnswerKey;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A question kept in the school's question bank (Decision #124). Staff only:
 * students see a copy of it once it is added to a quiz.
 */
class QuestionBankItem extends Model
{
    use BelongsToSchool, HasAnswerKey;

    public const DIFFICULTIES = ['easy', 'medium', 'hard'];

    protected $fillable = [
        'school_id', 'subject_id', 'grade_id', 'topic', 'difficulty', 'question_type', 'question_text',
        'points', 'options_json', 'answer_key_json', 'explanation', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'question_type' => QuestionType::class,
            'points' => 'decimal:2',
            'options_json' => 'array',
            'answer_key_json' => 'array',
        ];
    }

    public static function difficultyLabel(?string $difficulty): string
    {
        return match ($difficulty) {
            'easy' => __('Easy'),
            'medium' => __('Medium'),
            'hard' => __('Hard'),
            default => '—',
        };
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AssessmentQuestion, $this>
     */
    public function uses(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class, 'bank_item_id');
    }
}
