<?php

namespace App\Domains\Learning\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Learning\Enums\LiveLessonMode;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A live lesson for one class at a set time, online with a meeting link
 * or in a room (Decision #82).
 */
class LiveLesson extends Model
{
    use Auditable, BelongsToSchool;

    /** Students may open the meeting link this many minutes before the start. */
    public const JOIN_EARLY_MINUTES = 15;

    public const MIN_MINUTES = 10;

    public const MAX_MINUTES = 240;

    /** How far ahead a lesson may be scheduled, in days. */
    public const MAX_DAYS_AHEAD = 90;

    protected $fillable = [
        'school_id', 'class_offering_id', 'title', 'mode', 'meeting_url', 'location', 'notes',
        'starts_at', 'ends_at', 'cancelled_at', 'cancel_reason', 'created_by_membership_id',
    ];

    protected $attributes = [
        'meeting_url' => null, 'location' => null, 'notes' => null, 'cancelled_at' => null, 'cancel_reason' => null,
    ];

    protected function casts(): array
    {
        return [
            'mode' => LiveLessonMode::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ClassOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'created_by_membership_id');
    }

    /**
     * Lessons that have not ended yet, cancelled ones included (so the
     * class sees the cancellation), soonest first.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUpcoming(Builder $query, int $days = 7): Builder
    {
        return $query->where('ends_at', '>', now())
            ->where('starts_at', '<=', now()->addDays($days))
            ->orderBy('starts_at');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isLive(): bool
    {
        return ! $this->isCancelled() && now()->between($this->starts_at, $this->ends_at);
    }

    /**
     * Students see the meeting link from a little before the start until the end.
     */
    public function canJoin(): bool
    {
        return ! $this->isCancelled()
            && $this->mode === LiveLessonMode::Online
            && $this->meeting_url !== null
            && now()->between($this->starts_at->subMinutes(self::JOIN_EARLY_MINUTES), $this->ends_at);
    }

    public function minutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }
}
