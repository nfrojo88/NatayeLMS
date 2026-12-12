<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Grading\Actions\SaveGradingScale;
use App\Domains\Grading\Models\GradingScale;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradingScaleController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(): View
    {
        return view('school.grading.index', ['scales' => GradingScale::with('bands')->orderByDesc('is_default')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('school.grading.form', ['scale' => new GradingScale, 'bands' => collect()]);
    }

    public function store(Request $request, SaveGradingScale $save): RedirectResponse
    {
        $data = $this->validated($request);
        $save->handle($data['name'], $data['bands']);

        return redirect()->route('school.grading.index')->with('status', __('Grading scale saved.'));
    }

    public function edit(GradingScale $scale): View
    {
        return view('school.grading.form', ['scale' => $scale, 'bands' => $scale->bands()->orderByDesc('min_percent')->get()]);
    }

    public function update(Request $request, GradingScale $scale, SaveGradingScale $save): RedirectResponse
    {
        $data = $this->validated($request, $scale);
        $save->handle($data['name'], $data['bands'], $scale);

        return redirect()->route('school.grading.index')->with('status', __('Grading scale updated. Recalculate draft results to apply it.'));
    }

    public function makeDefault(GradingScale $scale, SaveGradingScale $save): RedirectResponse
    {
        $save->makeDefault($scale);

        return back()->with('status', __('“:scale” is now the default scale.', ['scale' => $scale->name]));
    }

    /**
     * @return array{name: string, bands: list<array<string, mixed>>}
     */
    private function validated(Request $request, ?GradingScale $scale = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('grading_scales', 'name')
                ->where('school_id', $this->currentSchool->id())
                ->ignore($scale?->id)],
            'bands' => ['required', 'array', 'max:15'],
            'bands.*.label' => ['nullable', 'string', 'max:20'],
            'bands.*.min_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bands.*.max_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bands.*.grade_point' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'bands.*.remark' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
