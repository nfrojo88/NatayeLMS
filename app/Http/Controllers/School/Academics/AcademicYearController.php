<?php

namespace App\Http\Controllers\School\Academics;

use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Academics\Actions\SetCurrentAcademicYear;
use App\Domains\Academics\Enums\AcademicYearStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Term;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        return view('school.academics.years.index', [
            'years' => AcademicYear::withCount(['terms', 'sections'])->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', InSchool::unique('academic_years', 'name')],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $overlaps = AcademicYear::whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages(['start_date' => __('Academic years cannot overlap.')]);
        }

        $year = AcademicYear::create($data);

        return redirect()->route('school.academics.years.show', $year)->with('status', __(':year created. Add its terms below.', ['year' => $year->name]));
    }

    public function show(AcademicYear $year): View
    {
        return view('school.academics.years.show', [
            'year' => $year->load('terms'),
            'sections' => $year->sections()->with('grade')->withCount('activeEnrollments')->get()
                ->sortBy([fn ($a, $b) => $a->grade->sequence <=> $b->grade->sequence, ['name', 'asc']]),
            'grades' => Grade::orderBy('sequence')->get(),
        ]);
    }

    public function makeCurrent(AcademicYear $year, SetCurrentAcademicYear $setCurrent): RedirectResponse
    {
        $setCurrent->handle($year);

        return back()->with('status', __(':year is now the current academic year.', ['year' => $year->name]));
    }

    public function updateStatus(Request $request, AcademicYear $year): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AcademicYearStatus::class)]]);
        $status = AcademicYearStatus::from($data['status']);

        if ($year->is_current && $status === AcademicYearStatus::Archived) {
            throw ValidationException::withMessages(['status' => __('Make another year current before archiving this one.')]);
        }

        $year->update(['status' => $status]);

        return back()->with('status', __('Academic year status updated.'));
    }

    public function storeTerm(Request $request, AcademicYear $year, CreateTerm $createTerm): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('terms', 'name')->where('academic_year_id', $year->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $createTerm->handle($year, $data['name'], Carbon::parse($data['start_date']), Carbon::parse($data['end_date']));

        return back()->with('status', __('Term added.'));
    }

    public function destroyTerm(AcademicYear $year, Term $term): RedirectResponse
    {
        abort_unless($term->academic_year_id === $year->id, 404);

        if (ClassOffering::where('term_id', $term->id)->exists()) {
            throw ValidationException::withMessages(['term' => __('This term has subject offerings and cannot be removed.')]);
        }

        $term->delete();

        return back()->with('status', __('Term removed.'));
    }
}
