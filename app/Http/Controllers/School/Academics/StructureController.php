<?php

namespace App\Http\Controllers\School\Academics;

use App\Domains\Academics\Actions\ApplyStructureTemplate;
use App\Domains\Academics\Models\EducationLevel;
use App\Domains\Academics\Models\Grade;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Education levels and grades.
 */
class StructureController extends Controller
{
    public function index(): View
    {
        return view('school.academics.structure', [
            'levels' => EducationLevel::with('grades')->orderBy('sequence')->get(),
        ]);
    }

    public function applyTemplate(ApplyStructureTemplate $applyTemplate, CurrentSchool $currentSchool): RedirectResponse
    {
        if (! $applyTemplate->handle($currentSchool->require())) {
            throw ValidationException::withMessages(['template' => __('The template can only be added when the school has no education levels.')]);
        }

        return back()->with('status', __('Primary (Grades 1–8) and Secondary (Grades 9–12) were added. Rename or extend them as needed.'));
    }

    public function storeLevel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', InSchool::unique('education_levels', 'code')],
        ]);

        EducationLevel::create($data + ['sequence' => (int) EducationLevel::max('sequence') + 1]);

        return back()->with('status', __('Education level added.'));
    }

    public function storeGrade(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'education_level_id' => ['required', 'integer', InSchool::exists('education_levels')],
            'name' => ['required', 'string', 'max:50', InSchool::unique('grades', 'name')],
            'grade_number' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        Grade::create($data + ['sequence' => (int) Grade::max('sequence') + 1]);

        return back()->with('status', __('Grade added.'));
    }

    public function updateGrade(Request $request, Grade $grade): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', InSchool::unique('grades', 'name')->ignore($grade->id)],
        ]);

        $grade->update($data);

        return back()->with('status', __('Grade renamed.'));
    }
}
