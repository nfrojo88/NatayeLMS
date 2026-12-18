<?php

namespace App\Domains\Transport\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A stop on a bus route, with pick-up and drop-off times (Decision #108).
 */
class BusStop extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'bus_route_id', 'name', 'position', 'morning_time', 'afternoon_time'];

    protected $attributes = ['morning_time' => null, 'afternoon_time' => null];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /** @return BelongsTo<BusRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }
}
