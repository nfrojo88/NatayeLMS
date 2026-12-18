<?php

namespace App\Domains\People\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone a family allows to collect their child from school (Decision #105).
 */
class PickupContact extends Model
{
    use Auditable, BelongsToSchool;

    public const MAX_PER_STUDENT = 6;

    protected $fillable = ['school_id', 'student_id', 'full_name', 'relationship', 'phone', 'note', 'added_by_user_id'];

    protected $attributes = ['note' => null];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_user_id');
    }
}
