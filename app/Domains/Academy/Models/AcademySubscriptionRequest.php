<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\RequestStatus;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school or family asking Nataye to start a subscription once they have paid.
 */
class AcademySubscriptionRequest extends Model
{
    protected $fillable = [
        'audience', 'school_id', 'user_id', 'requested_by_user_id', 'academy_plan_id', 'phone', 'payment_reference', 'note',
        'status', 'decision_note', 'academy_subscription_id', 'decided_by_user_id', 'decided_at',
    ];

    protected $attributes = ['user_id' => null, 'payment_reference' => null, 'note' => null, 'status' => 'pending', 'decision_note' => null];

    protected function casts(): array
    {
        return ['audience' => Audience::class, 'status' => RequestStatus::class, 'decided_at' => 'datetime'];
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** The student the subscription is for (student plans). @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /** @return BelongsTo<AcademyPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(AcademyPlan::class, 'academy_plan_id');
    }
}
