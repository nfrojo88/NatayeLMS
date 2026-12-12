<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Tenancy\Rules\InSchool;
use App\Domains\Timetable\Actions\AddTimetableEntry;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function show(Section $section): View
    {
        $section->load(['grade', 'academicYear']);

        return view('school.timetable.show', [
            'section' => $section,
            'entries' => TimetableEntry::where('section_id', $section->id)
                ->with(['subject', 'teacher.user'])
                ->orderBy('starts_at')
                ->get()
                ->groupBy('day_of_week'),
            'offerings' => $section->offerings()->with(['subject', 'teacher.user'])->get()->sortBy('subject.name'),
        ]);
    }

    public function store(Request $request, Section $section, AddTimetableEntry $addEntry): RedirectResponse
    {
        $data = $request->validate([
            'class_offering_id' => ['required', 'integer', InSchool::exists('class_offerings')->where('section_id', $section->id)],
            'day_of_week' => ['required', 'integer', Rule::in(array_keys(TimetableEntry::DAYS))],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $addEntry->handle(
            ClassOffering::findOrFail($data['class_offering_id']),
            (int) $data['day_of_week'],
            $data['starts_at'],
            $data['ends_at'],
            $data['room'] ?? $section->room,
        );

        return back()->with('status', __('Period added.'));
    }

    public function destroy(Section $section, TimetableEntry $entry): RedirectResponse
    {
        abort_unless($entry->section_id === $section->id, 404);

        $entry->delete();

        return back()->with('status', __('Period removed.'));
    }
}
