<?php

namespace App\Domains\Grading\Models;

use App\Domains\Academics\Models\Subject;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCardItem extends Model
{
    use BelongsToSchool;

    public $timestamps = false;

    protected $fillable = ['school_id', 'report_card_id', 'subject_id', 'score', 'grade_label', 'remark'];

    protected function casts(): array
    {
        return ['score' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
