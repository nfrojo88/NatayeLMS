<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Communication\Actions\AnnouncementAudienceResolver;
use App\Domains\Communication\Actions\AnnouncementReads;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Learning\Models\LearningResource;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Learning\ResourceController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Notifications, announcements and lesson file downloads for the mobile
 * app, in the chosen school.
 */
class InboxController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function notifications(Request $request): JsonResponse
    {
        $page = $this->notificationQuery($request)->latest()->paginate(30);

        return response()->json([
            'data' => $page->getCollection()->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'kind' => $n->data['kind'] ?? null,
                'title' => $n->data['title'] ?? null,
                'body' => $n->data['body'] ?? null,
                'url' => $n->data['url'] ?? null,
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'unread' => $this->notificationQuery($request)->whereNull('read_at')->count(),
            ],
        ]);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $this->notificationQuery($request)->whereKey($notification)->firstOrFail()->markAsRead();

        return response()->json(['message' => __('Marked as read.')]);
    }

    public function announcements(Request $request, AnnouncementAudienceResolver $audience, AnnouncementReads $reads): JsonResponse
    {
        $items = $audience->visibleTo(Announcement::live(), $this->currentSchool->membership())
            ->latest('published_at')
            ->paginate(20);
        $readIds = $reads->readIds($items->items(), $request->user())->flip();

        return response()->json([
            'data' => $items->getCollection()->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'body' => $a->body,
                'published_at' => $a->published_at?->toIso8601String(),
                'read' => $readIds->has($a->id),
            ])->values(),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage()],
        ]);
    }

    /**
     * The app tells the school the announcement was opened (Decision #86).
     */
    public function readAnnouncement(Request $request, Announcement $announcement, AnnouncementAudienceResolver $audience, AnnouncementReads $reads): JsonResponse
    {
        abort_unless($announcement->isLive() && $audience->visibleTo(Announcement::whereKey($announcement->id), $this->currentSchool->membership())->exists(), 404);

        $reads->record($announcement, $request->user());

        return response()->json(['message' => __('Marked as read.')]);
    }

    public function download(Request $request, LearningResource $resource): StreamedResponse
    {
        abort_unless(ResourceController::allows($request->user(), $resource), 403);

        return Storage::disk(LearningResource::DISK)->download($resource->storage_key, $resource->original_name);
    }

    /**
     * @return Builder<DatabaseNotification>
     */
    private function notificationQuery(Request $request)
    {
        return $request->user()->notifications()->getQuery()->where('school_id', $this->currentSchool->require()->id);
    }
}
