<?php

namespace App\Http\Controllers;

use App\Domains\Tenancy\Http\Middleware\ResolveCurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolSelectionController extends Controller
{
    public function index(Request $request): View
    {
        return view('schools.select', [
            'memberships' => $request->user()->accessibleMemberships()->with('school')->get()->sortBy('school.name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['school_id' => ['required', 'integer']]);

        $allowed = $request->user()->accessibleMemberships()->where('school_id', $validated['school_id'])->exists();

        abort_unless($allowed, 403);

        $request->session()->put(ResolveCurrentSchool::SESSION_KEY, (int) $validated['school_id']);

        return redirect()->route('dashboard');
    }
}
