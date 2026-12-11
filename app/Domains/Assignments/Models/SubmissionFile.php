<?php

namespace App\Domains\Assignments\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

class SubmissionFile extends Model
{
    use BelongsToSchool;

    public const DISK = 'local';

    protected $fillable = ['school_id', 'submission_id', 'storage_key', 'original_filename', 'mime_type', 'file_size'];

    protected $hidden = ['storage_key'];

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->file_size, precision: 1);
    }

    /**
     * @return BelongsTo<AssignmentSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'submission_id');
    }
}
