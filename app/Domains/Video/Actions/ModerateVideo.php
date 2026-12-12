<?php

namespace App\Domains\Video\Actions;

use App\Domains\Video\Enums\ReportReason;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Models\Video;
use App\Domains\Video\Models\VideoReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Publishing, viewer reports and moderation (Blueprint §7.3 steps 8–9).
 * Blocked videos disappear from the library and from lessons until a
 * moderator restores them. Every change is in the audit log (Video is
 * Auditable).
 */
class ModerateVideo
{
    public function publish(Video $video, bool $publish): void
    {
        if ($video->status === VideoStatus::Blocked) {
            throw ValidationException::withMessages(['video' => __('A blocked video can only be restored by a moderator.')]);
        }

        $video->update($publish
            ? ['status' => VideoStatus::Published, 'published_at' => $video->published_at ?? now()]
            : ['status' => VideoStatus::Draft]);
    }

    public function report(Video $video, User $user, ReportReason $reason, ?string $details): VideoReport
    {
        $existing = VideoReport::where('video_id', $video->id)
            ->where('reported_by_user_id', $user->id)
            ->where('status', VideoReport::OPEN)
            ->first();

        if ($existing) {
            throw ValidationException::withMessages(['reason' => __('You have already reported this video. A moderator will review it.')]);
        }

        return VideoReport::create([
            'video_id' => $video->id,
            'reported_by_user_id' => $user->id,
            'reason' => $reason,
            'details' => $details,
        ]);
    }

    public function block(Video $video, User $moderator, string $reason): void
    {
        DB::transaction(function () use ($video, $moderator, $reason) {
            $video->update(['status' => VideoStatus::Blocked, 'blocked_reason' => $reason]);
            $this->resolveOpen($video, $moderator, VideoReport::BLOCKED, $reason);
        });
    }

    public function restore(Video $video): void
    {
        if ($video->status !== VideoStatus::Blocked) {
            throw ValidationException::withMessages(['video' => __('Only blocked videos can be restored.')]);
        }

        $video->update(['status' => $video->published_at ? VideoStatus::Published : VideoStatus::Draft, 'blocked_reason' => null]);
    }

    public function dismiss(VideoReport $report, User $moderator, ?string $note): void
    {
        if ($report->status !== VideoReport::OPEN) {
            throw ValidationException::withMessages(['report' => __('This report has already been handled.')]);
        }

        $report->update([
            'status' => VideoReport::DISMISSED,
            'resolved_by_user_id' => $moderator->id,
            'resolved_at' => now(),
            'resolution_note' => $note,
        ]);
    }

    private function resolveOpen(Video $video, User $moderator, string $status, string $note): void
    {
        $video->reports()->where('status', VideoReport::OPEN)->update([
            'status' => $status,
            'resolved_by_user_id' => $moderator->id,
            'resolved_at' => now(),
            'resolution_note' => mb_substr($note, 0, 255),
        ]);
    }
}
