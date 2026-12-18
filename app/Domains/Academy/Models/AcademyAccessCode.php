<?php

namespace App\Domains\Academy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A one-time code sold for a student plan; entering it starts a subscription.
 */
class AcademyAccessCode extends Model
{
    protected $fillable = ['code', 'academy_plan_id', 'batch', 'expires_on', 'used_at', 'used_by_user_id', 'created_by_user_id'];

    protected $attributes = ['expires_on' => null, 'used_at' => null, 'used_by_user_id' => null];

    protected function casts(): array
    {
        return ['expires_on' => 'date', 'used_at' => 'datetime'];
    }

    /** @return BelongsTo<AcademyPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(AcademyPlan::class, 'academy_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by_user_id');
    }
}
