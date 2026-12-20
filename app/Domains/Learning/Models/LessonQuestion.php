<?php

namespace App\Domains\Learning\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A multiple-choice question at the end of a lesson (Decision #121).
 */
class LessonQuestion extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'lesson_id', 'question_text', 'options_json', 'correct_option', 'explanation', 'sequence'];

    protected $hidden = ['correct_option', 'explanation'];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'correct_option' => 'integer',
            'sequence' => 'integer',
        ];
    }

    /**
     * @return list<string>
     */
    public function options(): array
    {
        return array_values($this->options_json ?? []);
    }

    public function correctText(): string
    {
        return $this->options()[$this->correct_option] ?? '—';
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
