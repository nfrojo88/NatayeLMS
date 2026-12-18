<?php

namespace App\Domains\Academy\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Another try at a question the student got wrong before ("My mistakes").
 */
class AcademyQuestionRetry extends Model
{
    protected $fillable = ['user_id', 'academy_question_id', 'chosen_option', 'is_correct'];

    protected function casts(): array
    {
        return ['chosen_option' => 'integer', 'is_correct' => 'boolean'];
    }
}
