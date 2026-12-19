<?php

namespace App\Domains\Fees\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one student owes for one charge, after any discount.
 *
 * Filled in by Fees::account(): how much of it the payments cover.
 *
 * @property int $paid_birr
 */
class FeeBill extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'fee_charge_id', 'student_id', 'amount_birr', 'discount_birr', 'discount_reason', 'reminded_at'];

    protected $attributes = ['discount_birr' => 0, 'discount_reason' => null];

    protected array $auditExclude = ['reminded_at'];

    protected function casts(): array
    {
        return ['amount_birr' => 'integer', 'discount_birr' => 'integer', 'reminded_at' => 'datetime'];
    }

    /** @return BelongsTo<FeeCharge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(FeeCharge::class, 'fee_charge_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function due(): int
    {
        return max(0, $this->amount_birr - $this->discount_birr);
    }
}
