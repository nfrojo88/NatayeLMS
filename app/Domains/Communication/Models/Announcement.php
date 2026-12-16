<?php

namespace App\Domains\Communication\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Communication\Enums\AnnouncementAudience;
use App\Domains\Communication\Enums\AnnouncementStatus;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    use Auditable, BelongsToSchool;

    public const TARGET_CLASS_OFFERING = 'class_offering';

    protected $fillable = [
        'school_id', 'campus_id', 'title', 'body', 'audience_type', 'status',
        'published_at', 'expires_at', 'created_by_user_id',
    ];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'audience_type' => AnnouncementAudience::class,
            'status' => AnnouncementStatus::class,
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Published, already started and not expired.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', AnnouncementStatus::Published)
            ->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isLive(): bool
    {
        return $this->status === AnnouncementStatus::Published
            && $this->published_at?->isPast()
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * @return list<int>
     */
    public function targetOfferingIds(): array
    {
        return $this->targets
            ->where('target_type', self::TARGET_CLASS_OFFERING)
            ->pluck('target_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return HasMany<AnnouncementTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(AnnouncementTarget::class);
    }

    /**
     * @return HasMany<AnnouncementRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
