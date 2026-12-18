<?php

namespace App\Domains\Facilities\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shared room staff can book, such as a lab or the hall (Decision #111).
 */
class Room extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'capacity', 'description', 'is_active'];

    protected $attributes = ['capacity' => null, 'description' => null, 'is_active' => true];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }

    /** @param Builder<Room> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return HasMany<RoomBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class);
    }
}
