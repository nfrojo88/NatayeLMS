<?php

namespace App\Http\Controllers\School\Academics;

use App\Domains\Academics\Models\Subject;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        return view('school.academics.subjects', ['subjects' => Subject::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', InSchool::unique('subjects', 'code')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Subject::create(['code' => strtoupper($data['code'])] + $data);

        return back()->with('status', __('Subject :name added.', ['name' => $data['name']]));
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $subject->update($data);

        return back()->with('status', __('Subject updated.'));
    }
}
