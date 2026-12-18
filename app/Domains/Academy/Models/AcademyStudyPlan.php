<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\ExamLevel;
use Illuminate\Database\Eloquent\Model;

/**
 * A student's chosen exam and how many lessons and practice sets they aim to finish each week.
 */
class AcademyStudyPlan extends Model
{
    protected $fillable = ['user_id', 'exam_level', 'weekly_goal'];

    protected function casts(): array
    {
        return ['exam_level' => ExamLevel::class, 'weekly_goal' => 'integer'];
    }
}
