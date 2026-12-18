<?php

namespace App\Domains\Activities\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A club or after-school activity (Decision #107).
 *
 * @property int|null $members_count
 */
class Club extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'description', 'meets', 'leader_membership_id', 'capacity', 'open_to_join', 'archived_at'];

    protected $attributes = ['description' => null, 'meets' => null, 'capacity' => null, 'open_to_join' => true, 'archived_at' => null];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'open_to_join' => 'boolean', 'archived_at' => 'datetime'];
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'leader_membership_id');
    }

    /** @return HasMany<ClubMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ClubMember::class);
    }

    /** @return HasMany<ClubNotice, $this> */
    public function notices(): HasMany
    {
        return $this->hasMany(ClubNotice::class);
    }

    /** @param Builder<Club> $query */
    public function scopeRunning(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /** Needs withCount('members'). */
    public function isFull(): bool
    {
        return $this->capacity !== null && (int) $this->members_count >= $this->capacity;
    }
}
