<?php

namespace App\Domains\Grading\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class GradingScaleBand extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'grading_scale_id', 'label', 'min_percent', 'max_percent', 'grade_point', 'remark'];

    protected function casts(): array
    {
        return [
            'min_percent' => 'decimal:2',
            'max_percent' => 'decimal:2',
            'grade_point' => 'decimal:2',
        ];
    }
}
