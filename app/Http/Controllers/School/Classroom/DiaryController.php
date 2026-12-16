<?php

namespace App\Http\Controllers\School\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Learning\ClassDiary;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The class diary for staff (Decision #92): written by whoever teaches the
 * class, read by everyone who may open the class.
 */
class DiaryController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(Request $request, ClassOffering $offering): View
    {
        $this->authorize('view', $offering);
        $offering->load(['subject', 'section.grade', 'academicYear']);
        $today = $this->currentSchool->require()->today();

        // The day being written: the one asked for, or today.
        $editing = ClassDiaryEntry::where('class_offering_id', $offering->id)
            ->whereDate('entry_date', $request->filled('date') ? (string) $request->query('date') : $today->toDateString())
            ->first();

        return view('school.diary.index', [
            'offering' => $offering,
            'today' => $today,
            'canWrite' => Gate::allows('teach', $offering),
            'editing' => $editing,
            'todayEntry' => $editing?->entry_date->toDateString() === $today->toDateString() || ClassDiaryEntry::where('class_offering_id', $offering->id)->whereDate('entry_date', $today->toDateString())->exists(),
            'editFrom' => $today->subDays(ClassDiaryEntry::EDIT_DAYS),
            'entries' => ClassDiaryEntry::where('class_offering_id', $offering->id)
                ->with('writtenBy.user')
                ->orderByDesc('entry_date')
                ->paginate(30),
        ]);
    }

    public function store(Request $request, ClassOffering $offering, ClassDiary $diary): RedirectResponse
    {
        $this->authorize('teach', $offering);

        $data = $request->validate([
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'topic' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'homework' => ['nullable', 'string', 'max:1000'],
        ]);

        $diary->save($offering, $data, $this->currentSchool->membership());

        return redirect()->route('school.classes.diary', $offering)->with('status', __('Diary saved. Students and families can read it.'));
    }

    public function destroy(ClassOffering $offering, ClassDiaryEntry $entry): RedirectResponse
    {
        $this->authorize('teach', $offering);
        abort_unless($entry->class_offering_id === $offering->id, 404);

        if ($entry->entry_date->lt($this->currentSchool->require()->today()->subDays(ClassDiaryEntry::EDIT_DAYS))) {
            return back()->withErrors(['entry' => __('Entries older than :days days can no longer be changed.', ['days' => ClassDiaryEntry::EDIT_DAYS])]);
        }

        $entry->delete();

        return redirect()->route('school.classes.diary', $offering)->with('status', __('Diary entry deleted.'));
    }
}
