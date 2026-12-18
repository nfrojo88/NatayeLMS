<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\ExamLevel;
use Illuminate\Database\Eloquent\Model;

/**
 * When a national exam starts, as Nataye announces it.
 */
class AcademyExamDate extends Model
{
    protected $fillable = ['exam_level', 'exam_on', 'label'];

    protected $attributes = ['label' => null];

    protected function casts(): array
    {
        return ['exam_level' => ExamLevel::class, 'exam_on' => 'date'];
    }
}
