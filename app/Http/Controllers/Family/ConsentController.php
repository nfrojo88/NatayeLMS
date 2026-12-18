<?php

namespace App\Http\Controllers\Family;

use App\Domains\Communication\Models\ConsentRequest;
use App\Domains\Communication\Models\ConsentResponse;
use App\Domains\Communication\PermissionSlips;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guardians answer permission slips for their child (Decision #104). Any
 * verified guardian may answer; the latest answer counts.
 */
class ConsentController extends Controller
{
    public function __construct(
        private readonly PermissionSlips $slips,
        private readonly GuardianAccess $access,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Request $request, Student $student): View
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        return view('family.consent', [
            'student' => $student,
            'requests' => $this->slips->forStudent($student),
            'today' => $this->currentSchool->require()->today(),
        ]);
    }

    public function respond(Request $request, Student $student, ConsentRequest $consent): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($this->slips->forStudent($student)->contains('id', $consent->id), 404);

        if (! $consent->isOpen($this->currentSchool->require()->today())) {
            return back()->withErrors(['consent' => __('This permission slip is closed. Please contact the school.')]);
        }

        $data = $request->validate([
            'agreed' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        ConsentResponse::updateOrCreate(
            ['consent_request_id' => $consent->id, 'student_id' => $student->id],
            ['agreed' => (bool) $data['agreed'], 'note' => $data['note'] ?? null, 'responded_by_user_id' => $request->user()->id],
        );

        return redirect()->route('family.consent', $student)
            ->with('status', $data['agreed'] ? __('Thank you. You gave permission for :name.', ['name' => $student->first_name]) : __('Thank you. You did not give permission for :name.', ['name' => $student->first_name]));
    }
}
