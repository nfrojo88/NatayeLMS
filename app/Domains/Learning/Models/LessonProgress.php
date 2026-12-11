<?php

namespace App\Domains\Learning\Models;

use App\Domains\Learning\Enums\LessonProgressStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    use BelongsToSchool;

    protected $table = 'lesson_progress';

    protected $fillable = [
        'school_id', 'lesson_id', 'student_id', 'status', 'progress_percent',
        'started_at', 'completed_at', 'last_accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LessonProgressStatus::class,
            'progress_percent' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    public function isCompleted(): bool
    {
        return $this->status === LessonProgressStatus::Completed;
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
