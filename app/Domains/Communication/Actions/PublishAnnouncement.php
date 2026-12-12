<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Communication\Enums\AnnouncementStatus;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Publish an announcement now and notify its audience (in-app, and by email
 * for activated accounts). Notifications are queued.
 */
class PublishAnnouncement
{
    public function __construct(
        private readonly AnnouncementAudienceResolver $audience,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function handle(Announcement $announcement): Announcement
    {
        if ($announcement->status !== AnnouncementStatus::Draft) {
            throw ValidationException::withMessages(['status' => __('Only drafts can be published.')]);
        }

        if ($announcement->expires_at !== null && $announcement->expires_at->isPast()) {
            throw ValidationException::withMessages(['expires_at' => __('The expiry time has already passed.')]);
        }

        $announcement->update(['status' => AnnouncementStatus::Published, 'published_at' => now()]);

        $school = $this->currentSchool->require();

        Notification::send($this->audience->recipients($announcement), new SchoolNotification(
            $school->id,
            $school->name,
            SchoolNotification::KIND_ANNOUNCEMENT,
            $announcement->title,
            $announcement->body,
            route('school.announcements.show', $announcement),
        ));

        return $announcement;
    }
}
