<?php

namespace App\Domains\Video\Actions;

use App\Domains\Video\Enums\VideoProvider;
use App\Domains\Video\Models\Video;
use App\Domains\Video\Models\VideoWatchProgress;
use App\Models\User;

/**
 * Where a viewer stopped, so they can continue later. A video counts as
 * watched at 90 %. Uploaded videos learn their length from the player.
 */
class RecordWatchProgress
{
    public const COMPLETE_AT = 0.9;

    public function handle(Video $video, User $user, int $position, ?int $duration, bool $completed = false): VideoWatchProgress
    {
        if ($duration !== null && $duration > 0 && $video->duration_seconds === null && $video->video_provider === VideoProvider::Upload) {
            $video->forceFill(['duration_seconds' => $duration])->saveQuietly();
        }

        $length = $video->duration_seconds ?? $duration;
        $position = max(0, $length ? min($position, $length) : $position);

        $progress = VideoWatchProgress::firstOrNew(['video_id' => $video->id, 'user_id' => $user->id]);
        $progress->fill([
            'last_position_seconds' => $position,
            'completed' => $progress->completed || $completed || ($length && $position >= $length * self::COMPLETE_AT),
            'last_watched_at' => now(),
        ])->save();

        return $progress;
    }
}
