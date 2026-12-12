<?php

namespace App\Http\Controllers\School;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\Campus;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Campuses of a school with more than one site. Students and staff can be
 * placed on a campus; the student list filters by it.
 */
class CampusController extends Controller
{
    public function index(CurrentSchool $currentSchool): View
    {
        return view('school.campuses.index', [
            'school' => $currentSchool->require(),
            'campuses' => Campus::withCount(['students', 'memberships'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Campus::create($this->validated($request));

        return back()->with('status', __('Campus added.'));
    }

    public function update(Request $request, Campus $campus): RedirectResponse
    {
        $campus->update($this->validated($request, $campus) + $request->validate([
            'status' => ['required', Rule::in([Campus::ACTIVE, Campus::INACTIVE])],
        ]));

        return back()->with('status', __('Campus saved.'));
    }

    public function destroy(Campus $campus): RedirectResponse
    {
        if ($campus->students()->exists() || $campus->memberships()->exists()) {
            throw ValidationException::withMessages(['campus' => __('Students or staff are placed on this campus. Move them or mark the campus inactive instead.')]);
        }

        $campus->delete();

        return back()->with('status', __('Campus removed.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Campus $campus = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', InSchool::unique('campuses', 'code')->ignore($campus?->id)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
