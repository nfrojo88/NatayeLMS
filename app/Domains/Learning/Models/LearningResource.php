<?php

namespace App\Domains\Learning\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Number;

/**
 * An uploaded file kept on the private disk. Downloaded only through a
 * signed link after an access check.
 */
class LearningResource extends Model
{
    use BelongsToSchool;

    public const DISK = 'local';

    protected $fillable = [
        'school_id', 'uploaded_by_user_id', 'title', 'resource_type', 'storage_key',
        'original_name', 'mime_type', 'file_size', 'visibility',
    ];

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
     * @return BelongsTo<User, $this>
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    /**
     * @return BelongsToMany<Lesson, $this>
     */
    public function lessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_resources', 'resource_id', 'lesson_id');
    }
}
