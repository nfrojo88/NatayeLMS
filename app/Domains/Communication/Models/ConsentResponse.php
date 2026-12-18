<?php

namespace App\Domains\Communication\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A guardian's yes or no to a permission slip for one child (Decision #104).
 */
class ConsentResponse extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'consent_request_id', 'student_id', 'agreed', 'note', 'responded_by_user_id'];

    protected $attributes = ['note' => null];

    protected function casts(): array
    {
        return ['agreed' => 'boolean'];
    }

    /** @return BelongsTo<ConsentRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ConsentRequest::class, 'consent_request_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by_user_id');
    }
}
