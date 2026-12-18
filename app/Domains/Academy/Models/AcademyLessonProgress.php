<?php

namespace App\Domains\Academy\Models;

use Illuminate\Database\Eloquent\Model;

class AcademyLessonProgress extends Model
{
    protected $table = 'academy_lesson_progress';

    protected $fillable = ['academy_lesson_id', 'user_id', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
