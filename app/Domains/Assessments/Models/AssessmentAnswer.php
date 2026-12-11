<?php

namespace App\Domains\Assessments\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * score_awarded is null while the answer waits for manual marking.
 */
class AssessmentAnswer extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'attempt_id', 'question_id', 'answer_json', 'score_awarded', 'feedback'];

    protected function casts(): array
    {
        return [
            'answer_json' => 'array',
            'score_awarded' => 'decimal:2',
        ];
    }

    /**
     * The answer as text, for teachers.
     */
    public function display(AssessmentQuestion $question): string
    {
        $value = $this->answer_json['value'] ?? null;

        if ($value === null || $value === '') {
            return '—';
        }

        return match ($question->question_type->value) {
            'multiple_choice' => $question->options()[(int) $value] ?? '—',
            'true_false' => $value ? 'True' : 'False',
            default => (string) $value,
        };
    }

    /**
     * @return BelongsTo<AssessmentAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class, 'attempt_id');
    }

    /**
     * @return BelongsTo<AssessmentQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'question_id');
    }
}
