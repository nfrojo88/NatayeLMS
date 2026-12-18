<?php

namespace App\Domains\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * A multiple-choice question with its answer and an explanation.
 */
class AcademyQuestion extends Model
{
    public const LETTERS = ['A', 'B', 'C', 'D', 'E'];

    protected $fillable = ['academy_question_set_id', 'sequence', 'body', 'options', 'correct_option', 'explanation'];

    protected $attributes = ['explanation' => null];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct_option' => 'integer', 'sequence' => 'integer'];
    }

    public static function letter(?int $option): string
    {
        return $option === null ? '—' : (self::LETTERS[$option] ?? '?');
    }

    public function bodyHtml(): HtmlString
    {
        return new HtmlString(Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    public function explanationHtml(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->explanation, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    /** @return BelongsTo<AcademyQuestionSet, $this> */
    public function set(): BelongsTo
    {
        return $this->belongsTo(AcademyQuestionSet::class, 'academy_question_set_id');
    }
}
