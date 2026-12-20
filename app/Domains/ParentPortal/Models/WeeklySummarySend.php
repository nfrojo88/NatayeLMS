<?php

namespace App\Domains\ParentPortal\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A child's weekly summary has gone out for a week (Decision #123).
 */
class WeeklySummarySend extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'week_start', 'recipients', 'sent_at'];

    protected function casts(): array
    {
        return ['week_start' => 'date', 'sent_at' => 'datetime', 'recipients' => 'integer'];
    }
}
