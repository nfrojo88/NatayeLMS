<?php

namespace App\Domains\Learning\Actions;

use App\Domains\Learning\Enums\LessonProgressStatus;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\People\Models\Student;

class RecordLessonProgress
{
    /**
     * The student opened the lesson.
     */
    public function opened(Lesson $lesson, Student $student): LessonProgress
    {
        $progress = $this->find($lesson, $student);

        if ($progress->status === LessonProgressStatus::NotStarted) {
            $progress->fill([
                'status' => LessonProgressStatus::InProgress,
                'progress_percent' => 50,
                'started_at' => now(),
            ]);
        }

        $progress->last_accessed_at = now();
        $progress->save();

        return $progress;
    }

    public function completed(Lesson $lesson, Student $student): LessonProgress
    {
        $progress = $this->find($lesson, $student);

        $progress->fill([
            'status' => LessonProgressStatus::Completed,
            'progress_percent' => 100,
            'started_at' => $progress->started_at ?? now(),
            'completed_at' => $progress->completed_at ?? now(),
            'last_accessed_at' => now(),
        ])->save();

        return $progress;
    }

    private function find(Lesson $lesson, Student $student): LessonProgress
    {
        return LessonProgress::firstOrNew(
            ['lesson_id' => $lesson->id, 'student_id' => $student->id],
            ['status' => LessonProgressStatus::NotStarted, 'progress_percent' => 0],
        );
    }
}
