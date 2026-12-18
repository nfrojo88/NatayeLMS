<?php

namespace App\Domains\Transport\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message to the families on a bus route, such as a late bus (Decision #108).
 */
class BusNotice extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'bus_route_id', 'body', 'posted_by_membership_id'];

    /** @return BelongsTo<SchoolMembership, $this> */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'posted_by_membership_id');
    }
}
