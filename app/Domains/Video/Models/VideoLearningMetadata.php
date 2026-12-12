<?php

namespace App\Domains\Video\Models;

use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Subject;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoLearningMetadata extends Model
{
    use BelongsToSchool;

    protected $table = 'video_learning_metadata';

    public $timestamps = false;

    protected $fillable = ['school_id', 'video_id', 'grade_id', 'subject_id', 'topic', 'curriculum_reference'];

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
