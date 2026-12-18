<?php

namespace App\Http\Controllers\Family;

use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Health;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentHealth;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guardians keep their child's health and emergency information up to date
 * (Decision #103). Every verified link may read and change it.
 */
class HealthController extends Controller
{
    public function __construct(
        private readonly Health $health,
        private readonly GuardianAccess $access,
    ) {}

    public function show(Request $request, Student $student): View
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        return view('school.health.show', [
            'student' => $student,
            'health' => $this->health->record($student)->loadMissing('updatedBy'),
            'canEdit' => true,
            'action' => route('family.health.update', $student),
            'back' => [route('family.show', $student), $student->fullName()],
            'bloodGroups' => StudentHealth::BLOOD_GROUPS,
            'family' => true,
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        $changed = $this->health->save($student, Health::validated($request), $request->user());

        return redirect()->route('family.health', $student)
            ->with('status', $changed ? __('Thank you. The school can now see the updated information.') : __('Nothing changed.'));
    }
}
