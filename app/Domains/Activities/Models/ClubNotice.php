<?php

namespace App\Domains\Activities\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A short notice from a club's leader to its members and their families
 * (Decision #107).
 */
class ClubNotice extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'club_id', 'body', 'posted_by_membership_id'];

    /** @return BelongsTo<Club, $this> */
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'posted_by_membership_id');
    }
}
