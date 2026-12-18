<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Academics\Actions\PromoteStudents;
use App\Domains\Academics\Models\Section;
use App\Domains\Grading\Models\YearEndDecision;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function create(Request $request): View
    {
        $sections = Section::with(['grade', 'academicYear'])->get()
            ->sortBy([fn ($a, $b) => $b->academicYear->start_date <=> $a->academicYear->start_date, fn ($a, $b) => $a->grade->sequence <=> $b->grade->sequence, ['name', 'asc']])
            ->values();

        $from = $request->integer('from_section_id') ? $sections->firstWhere('id', $request->integer('from_section_id')) : null;

        $decisions = $from === null ? collect() : YearEndDecision::where('academic_year_id', $from->academic_year_id)
            ->get()->keyBy('student_id');

        return view('school.students.promote', [
            'sections' => $sections,
            'from' => $from,
            'decisions' => $decisions,
            'roster' => $from?->activeEnrollments()->with('student')->get()->sortBy('student.last_name') ?? collect(),
        ]);
    }

    public function store(Request $request, PromoteStudents $promote): RedirectResponse
    {
        $data = $request->validate([
            'from_section_id' => ['required', 'integer', InSchool::exists('sections')],
            'to_section_id' => ['required', 'integer', 'different:from_section_id', InSchool::exists('sections')],
            'students' => ['required', 'array', 'min:1'],
            'students.*' => ['integer'],
        ]);

        $count = $promote->handle(
            Section::findOrFail($data['from_section_id']),
            Section::findOrFail($data['to_section_id']),
            array_map('intval', $data['students']),
        );

        return redirect()->route('school.academics.sections.show', $data['to_section_id'])
            ->with('status', trans_choice(':count student promoted.|:count students promoted.', $count));
    }
}
