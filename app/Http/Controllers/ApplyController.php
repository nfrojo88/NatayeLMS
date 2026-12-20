<?php

namespace App\Http\Controllers;

use App\Domains\Academics\Models\Grade;
use App\Domains\Admissions\Admissions;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The school's public admission page (Decision #119): no sign-in needed.
 */
class ApplyController extends Controller
{
    public function __construct(
        private readonly Admissions $admissions,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function show(School $school): View
    {
        $this->checkSchool($school);

        return view('admissions.apply', [
            'school' => $school,
            'open' => Admissions::isOpen($school),
            'intro' => $school->setting('applications_intro'),
            'grades' => $this->grades($school),
        ]);
    }

    public function store(Request $request, School $school): RedirectResponse
    {
        $this->checkSchool($school);
        abort_unless(Admissions::isOpen($school), 404);

        $data = $request->validate([
            'website' => ['prohibited'],
            'grade_id' => ['required', 'integer', Rule::in($this->grades($school)->pluck('id'))],
            'child_first_name' => ['required', 'string', 'max:100'],
            'child_middle_name' => ['nullable', 'string', 'max:100'],
            'child_last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today', 'after:'.now()->subYears(25)->toDateString()],
            'gender' => ['nullable', Rule::in(['Female', 'Male'])],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'guardian_name' => ['required', 'string', 'max:255'],
            'relationship' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+ ()\-]{7,32}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.regex' => __('Enter a phone number, for example 0911 22 33 44.'),
        ]);
        unset($data['website']);
        $data = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);

        $application = $this->admissions->submit($school, $data);

        return redirect()->route('admissions.status', $school->slug)
            ->with('submitted', $application->reference);
    }

    public function status(School $school): View
    {
        $this->checkSchool($school);

        return view('admissions.status', ['school' => $school, 'application' => null]);
    }

    public function check(Request $request, School $school): View
    {
        $this->checkSchool($school);
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:12'],
            'phone' => ['required', 'string', 'max:32'],
        ]);
        $application = $this->admissions->find($school, $data['reference'], $data['phone']);

        return view('admissions.status', [
            'school' => $school,
            'application' => $application,
            'notFound' => $application === null,
        ]);
    }

    private function checkSchool(School $school): void
    {
        abort_unless($school->status === SchoolStatus::Active, 404);
    }

    private function grades(School $school)
    {
        return $this->currentSchool->run($school, fn () => Grade::where('status', 'active')->orderBy('sequence')->orderBy('grade_number')->get(['id', 'name']));
    }
}
