<?php

namespace App\Domains\Facilities\Models;

use App\Domains\Academics\Models\Section;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member of staff's booking of a room for part of one day.
 */
class RoomBooking extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'room_id', 'membership_id', 'section_id', 'booked_on', 'starts_at', 'ends_at', 'purpose',
        'cancelled_at', 'cancelled_by_membership_id', 'cancel_reason',
    ];

    protected $attributes = ['section_id' => null, 'cancelled_at' => null, 'cancel_reason' => null];

    protected function casts(): array
    {
        return ['booked_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    /** @param Builder<RoomBooking> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function timeRange(): string
    {
        return substr((string) $this->starts_at, 0, 5).'–'.substr((string) $this->ends_at, 0, 5);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class);
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
