<?php

namespace App\Http\Controllers;

use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * In-app notifications of the current school.
 */
class NotificationController extends Controller
{
    public function index(Request $request, CurrentSchool $currentSchool): View
    {
        return view('notifications.index', [
            'notifications' => $this->query($request, $currentSchool)->latest()->paginate(25),
        ]);
    }

    public function preferences(CurrentSchool $currentSchool): View
    {
        return view('notifications.preferences', [
            'membership' => $currentSchool->membership(),
            'kinds' => SchoolNotification::KINDS,
        ]);
    }

    public function updatePreferences(Request $request, CurrentSchool $currentSchool): RedirectResponse
    {
        $request->validate(['email' => ['nullable', 'array'], 'email.*' => ['boolean']]);

        $email = collect(SchoolNotification::KINDS)
            ->mapWithKeys(fn ($label, $kind) => [$kind => $request->boolean("email.{$kind}")])
            ->all();

        $currentSchool->membership()->update(['notification_preferences_json' => ['email' => $email]]);

        return back()->with('status', __('Notification settings saved.'));
    }

    public function open(Request $request, CurrentSchool $currentSchool, string $notification): RedirectResponse
    {
        /** @var DatabaseNotification $item */
        $item = $this->query($request, $currentSchool)->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $url = (string) ($item->data['url'] ?? '');

        // Only follow links into this application.
        return Str::startsWith($url, url('/').'/')
            ? redirect()->to($url)
            : redirect()->route('notifications.index');
    }

    public function readAll(Request $request, CurrentSchool $currentSchool): RedirectResponse
    {
        $this->query($request, $currentSchool)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', __('All notifications marked as read.'));
    }

    /**
     * @return Builder<DatabaseNotification>
     */
    private function query(Request $request, CurrentSchool $currentSchool): Builder
    {
        return $request->user()->notifications()->getQuery()->where('school_id', $currentSchool->require()->id);
    }
}
