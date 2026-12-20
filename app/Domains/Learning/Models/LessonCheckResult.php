<?php

namespace App\Domains\Learning\Models;

use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's latest and best result on a lesson's check.
 */
class LessonCheckResult extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'lesson_id', 'student_id', 'score', 'total', 'best_score',
        'attempts', 'answers_json', 'passed_at', 'last_taken_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'total' => 'integer',
            'best_score' => 'integer',
            'attempts' => 'integer',
            'answers_json' => 'array',
            'passed_at' => 'datetime',
            'last_taken_at' => 'datetime',
        ];
    }

    public function percent(): int
    {
        return $this->total > 0 ? (int) round($this->score * 100 / $this->total) : 0;
    }

    public function bestPercent(): int
    {
        return $this->total > 0 ? (int) round($this->best_score * 100 / $this->total) : 0;
    }

    /**
     * The option the student last chose for a question, or null.
     */
    public function chosen(int $questionId): ?int
    {
        $value = $this->answers_json[(string) $questionId] ?? null;

        return $value === null ? null : (int) $value;
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
