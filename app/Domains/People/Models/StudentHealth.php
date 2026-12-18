<?php

namespace App\Domains\People\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's allergies, medical conditions, medicines and what to do in an
 * emergency (Decision #103).
 */
class StudentHealth extends Model
{
    use Auditable, BelongsToSchool;

    public const FIELDS = ['allergies', 'conditions', 'medications', 'emergency_plan', 'blood_group'];

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const MAX_LENGTH = 1000;

    protected $table = 'student_health_records';

    protected $fillable = [
        'school_id', 'student_id', 'allergies', 'conditions', 'medications', 'emergency_plan', 'blood_group', 'updated_by_user_id',
    ];

    /** An allergy or a medical condition that teachers should know about. */
    public function hasAlert(): bool
    {
        return filled($this->allergies) || filled($this->conditions);
    }

    public function isEmpty(): bool
    {
        return collect(self::FIELDS)->every(fn (string $f) => blank($this->{$f}));
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
