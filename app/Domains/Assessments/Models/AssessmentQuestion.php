<?php

namespace App\Domains\Assessments\Models;

use App\Domains\Assessments\Concerns\HasAnswerKey;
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
    use BelongsToSchool, HasAnswerKey;

    protected $fillable = [
        'school_id', 'assessment_id', 'bank_item_id', 'question_type', 'question_text', 'points', 'sequence', 'options_json', 'answer_key_json',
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
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<QuestionBankItem, $this>
     */
    public function bankItem(): BelongsTo
    {
        return $this->belongsTo(QuestionBankItem::class, 'bank_item_id');
    }
}
