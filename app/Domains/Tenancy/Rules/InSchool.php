<?php

namespace App\Domains\Tenancy\Rules;

use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules that only accept records of the current school.
 *
 * A plain "exists" rule would accept another school's id (Blueprint §6.14).
 */
final class InSchool
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('school_id', app(CurrentSchool::class)->require()->id);
    }

    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('school_id', app(CurrentSchool::class)->require()->id);
    }
}
