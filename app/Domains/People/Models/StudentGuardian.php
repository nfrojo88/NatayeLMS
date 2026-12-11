<?php

namespace App\Domains\People\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Link between a student and a guardian. Portal access requires verified_at.
 */
class StudentGuardian extends Pivot
{
    use Auditable, BelongsToSchool;

    protected $table = 'student_guardians';

    public $incrementing = true;

    protected $fillable = [
        'school_id', 'student_id', 'guardian_id', 'relationship', 'is_primary', 'can_pick_up',
        'can_view_academic', 'can_receive_notifications', 'verified_at', 'verified_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'can_pick_up' => 'boolean',
            'can_view_academic' => 'boolean',
            'can_receive_notifications' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
