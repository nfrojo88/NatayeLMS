<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\Audience;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Access to Nataye Academy for a whole school or for one student, between two dates.
 */
class AcademySubscription extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_CODE = 'code';

    protected $fillable = [
        'audience', 'school_id', 'user_id', 'academy_plan_id', 'starts_on', 'ends_on', 'source',
        'academy_access_code_id', 'note', 'cancelled_at', 'reminded_at', 'created_by_user_id',
    ];

    protected $attributes = ['school_id' => null, 'user_id' => null, 'note' => null, 'cancelled_at' => null, 'reminded_at' => null];

    protected function casts(): array
    {
        return ['audience' => Audience::class, 'starts_on' => 'date', 'ends_on' => 'date', 'cancelled_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    /**
     * Running on the given day (Y-m-d) and not cancelled.
     *
     * @param  Builder<AcademySubscription>  $query
     */
    public function scopeActiveOn(Builder $query, string $day): void
    {
        $query->whereNull('cancelled_at')->whereDate('starts_on', '<=', $day)->whereDate('ends_on', '>=', $day);
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<AcademyPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(AcademyPlan::class, 'academy_plan_id');
    }
}
