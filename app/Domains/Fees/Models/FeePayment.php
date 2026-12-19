<?php

namespace App\Domains\Fees\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money a family paid to the school, with its receipt number. A mistake is
 * voided with a reason, never deleted.
 */
class FeePayment extends Model
{
    use Auditable, BelongsToSchool;

    public const METHODS = ['cash', 'bank', 'telebirr', 'cheque', 'other'];

    protected $fillable = [
        'school_id', 'student_id', 'receipt_number', 'amount_birr', 'method', 'reference', 'paid_on', 'note',
        'recorded_by_membership_id', 'voided_at', 'void_reason', 'voided_by_membership_id',
    ];

    protected $attributes = ['reference' => null, 'note' => null, 'voided_at' => null, 'void_reason' => null];

    protected function casts(): array
    {
        return ['amount_birr' => 'integer', 'receipt_number' => 'integer', 'paid_on' => 'date', 'voided_at' => 'datetime'];
    }

    /** @param  Builder<self>  $query */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'recorded_by_membership_id');
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'voided_by_membership_id');
    }

    public function receipt(): string
    {
        return 'R-'.str_pad((string) $this->receipt_number, 6, '0', STR_PAD_LEFT);
    }

    public function isVoid(): bool
    {
        return $this->voided_at !== null;
    }

    public static function methodLabel(string $method): string
    {
        return match ($method) {
            'cash' => __('Cash'),
            'bank' => __('Bank deposit or transfer'),
            'telebirr' => __('Telebirr'),
            'cheque' => __('Cheque'),
            default => __('Other'),
        };
    }
}
