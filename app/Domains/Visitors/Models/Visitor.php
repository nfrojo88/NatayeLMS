<?php

namespace App\Domains\Visitors\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Visitors\Enums\VisitPurpose;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone signed in at reception (Decision #110).
 */
class Visitor extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'full_name', 'phone', 'organisation', 'purpose', 'host_membership_id', 'visiting', 'badge',
        'id_checked', 'note', 'signed_in_at', 'signed_out_at', 'signed_in_by_membership_id', 'signed_out_by_membership_id',
    ];

    protected $attributes = [
        'phone' => null, 'organisation' => null, 'visiting' => null, 'badge' => null, 'id_checked' => false, 'note' => null, 'signed_out_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'purpose' => VisitPurpose::class,
            'id_checked' => 'boolean',
            'signed_in_at' => 'datetime',
            'signed_out_at' => 'datetime',
        ];
    }

    /** @param Builder<Visitor> $query */
    public function scopeOnSite(Builder $query): void
    {
        $query->whereNull('signed_out_at');
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function host(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'host_membership_id');
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function signedInBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'signed_in_by_membership_id');
    }

    /** Who they came to see: a member of staff or what was typed. */
    public function seeing(): ?string
    {
        return $this->host?->user?->name ?? $this->visiting;
    }
}
