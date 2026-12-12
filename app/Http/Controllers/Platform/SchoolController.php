<?php

namespace App\Http\Controllers\Platform;

use App\Domains\Tenancy\Actions\ChangeSchoolStatus;
use App\Domains\Tenancy\Actions\OnboardSchool;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Platform Super Admin: school (tenant) lifecycle. Works across schools on purpose.
 */
class SchoolController extends Controller
{
    public function index(): View
    {
        return view('platform.schools.index', [
            'schools' => School::orderBy('name')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('platform.schools.create', ['timezones' => timezone_identifiers_list()]);
    }

    public function store(StoreSchoolRequest $request, OnboardSchool $onboardSchool): RedirectResponse
    {
        $school = $onboardSchool->handle($request->validated());

        return redirect()->route('platform.schools.show', $school)
            ->with('status', __('School created. An invitation was sent to the School Admin.'));
    }

    public function show(School $school): View
    {
        return view('platform.schools.show', [
            'school' => $school,
            'memberships' => SchoolMembership::acrossSchools()
                ->where('school_id', $school->id)
                ->with(['user', 'roles'])
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function updateStatus(Request $request, School $school, ChangeSchoolStatus $changeStatus): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(SchoolStatus::class)]]);

        $changeStatus->handle($school, SchoolStatus::from($validated['status']));

        return back()->with('status', __('School status updated.'));
    }
}
