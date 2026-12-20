<?php

namespace App\Domains\Assessments\Models;

use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * options_json: list of choice texts (multiple choice).
 * answer_key_json: {"correct": <index or bool>} or {"accepted": [..]} for
 * short answers. Hidden from serialization and never passed to student views.
 */
class AssessmentQuestion extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'assessment_id', 'question_type', 'question_text', 'points', 'sequence', 'options_json', 'answer_key_json',
        'explanation',
    ];

    protected $hidden = ['answer_key_json', 'explanation'];

    protected function casts(): array
    {
        return [
            'question_type' => QuestionType::class,
            'points' => 'decimal:2',
            'sequence' => 'integer',
            'options_json' => 'array',
            'answer_key_json' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function options(): array
    {
        return match ($this->question_type) {
            QuestionType::TrueFalse => ['True', 'False'],
            QuestionType::MultipleChoice => array_values($this->options_json ?? []),
            QuestionType::ShortAnswer => [],
        };
    }

    /**
     * The correct answer as text, for the review after marks are released.
     */
    public function correctText(): string
    {
        $key = $this->answer_key_json ?? [];

        return match ($this->question_type) {
            QuestionType::MultipleChoice => $this->options()[(int) ($key['correct'] ?? -1)] ?? '—',
            QuestionType::TrueFalse => ($key['correct'] ?? false) ? __('True') : __('False'),
            QuestionType::ShortAnswer => implode(' / ', $key['accepted'] ?? []) ?: '—',
        };
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
