<?php

namespace App\Domains\Video\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class VideoWatchProgress extends Model
{
    use BelongsToSchool;

    protected $table = 'video_watch_progress';

    protected $fillable = ['school_id', 'video_id', 'user_id', 'last_position_seconds', 'completed', 'last_watched_at'];

    protected function casts(): array
    {
        return [
            'completed' => 'boolean',
            'last_position_seconds' => 'integer',
            'last_watched_at' => 'datetime',
        ];
    }
}
