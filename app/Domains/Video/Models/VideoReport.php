<?php

namespace App\Domains\Video\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Video\Enums\ReportReason;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoReport extends Model
{
    use BelongsToSchool;

    public const OPEN = 'open';

    public const BLOCKED = 'blocked';

    public const DISMISSED = 'dismissed';

    protected $fillable = [
        'school_id', 'video_id', 'reported_by_user_id', 'reason', 'details', 'status',
        'resolved_by_user_id', 'resolved_at', 'resolution_note',
    ];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return ['reason' => ReportReason::class, 'resolved_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }
}
