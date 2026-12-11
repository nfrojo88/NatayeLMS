<?php

namespace App\Domains\Imports\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Import extends Model
{
    use BelongsToSchool;

    public const TYPE_STUDENTS = 'students';

    public const TYPE_STAFF = 'staff';

    protected $fillable = ['school_id', 'import_type', 'file_path', 'original_filename', 'status', 'summary_json', 'created_by_user_id'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['summary_json' => 'array'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
