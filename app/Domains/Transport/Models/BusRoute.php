<?php

namespace App\Domains\Transport\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A school bus route (Decision #108).
 *
 * @property int|null $riders_count
 */
class BusRoute extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'vehicle', 'driver_name', 'driver_phone', 'assistant_name', 'assistant_phone', 'seats'];

    protected $attributes = ['vehicle' => null, 'driver_name' => null, 'driver_phone' => null, 'assistant_name' => null, 'assistant_phone' => null, 'seats' => null];

    protected function casts(): array
    {
        return ['seats' => 'integer'];
    }

    /** @return HasMany<BusStop, $this> */
    public function stops(): HasMany
    {
        return $this->hasMany(BusStop::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<BusRider, $this> */
    public function riders(): HasMany
    {
        return $this->hasMany(BusRider::class);
    }

    /** @return HasMany<BusNotice, $this> */
    public function notices(): HasMany
    {
        return $this->hasMany(BusNotice::class);
    }

    /** Needs withCount('riders'). */
    public function isFull(): bool
    {
        return $this->seats !== null && (int) $this->riders_count >= $this->seats;
    }
}
