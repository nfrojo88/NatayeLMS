<?php

namespace App\Http\Controllers\School\Learning;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Learning\Actions\ScheduleLiveLesson;
use App\Domains\Learning\Enums\LiveLessonMode;
use App\Domains\Learning\Models\LiveLesson;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Teachers schedule and cancel live lessons for their classes (Decision #82).
 */
class LiveLessonController extends Controller
{
    public function store(Request $request, ClassOffering $offering, ScheduleLiveLesson $schedule): RedirectResponse
    {
        $this->authorize('teach', $offering);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'minutes' => ['required', 'integer'],
            'mode' => ['required', Rule::enum(LiveLessonMode::class)],
            'meeting_url' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $offering->loadMissing('subject');
        $lesson = $schedule->handle($offering, $data);

        return redirect()->route('school.classes.show', $offering)
            ->with('status', __('Live lesson ":title" scheduled. The class has been told.', ['title' => $lesson->title]));
    }

    public function cancel(Request $request, LiveLesson $lesson, ScheduleLiveLesson $schedule): RedirectResponse
    {
        $this->authorize('teach', $lesson->offering);

        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:255']]);
        $schedule->cancel($lesson, $data['cancel_reason'] ?? null);

        return back()->with('status', __('Live lesson cancelled. The class has been told.'));
    }
}
