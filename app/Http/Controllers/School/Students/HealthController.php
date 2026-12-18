<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\People\Health;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentHealth;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A student's health and emergency information for staff (Decision #103).
 */
class HealthController extends Controller
{
    public function __construct(private readonly Health $health) {}

    public function show(Student $student): View
    {
        abort_unless($this->health->staffCanView($student), 403);
        $this->health->logView($student);

        return view('school.health.show', [
            'student' => $student->loadMissing('activeEnrollment.section.grade'),
            'health' => $this->health->record($student)->loadMissing('updatedBy'),
            'canEdit' => $this->health->staffCanEdit(),
            'action' => route('school.students.health.update', $student),
            'back' => request()->user()->can('students.view') ? [route('school.students.show', $student), $student->fullName()] : null,
            'bloodGroups' => StudentHealth::BLOOD_GROUPS,
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        abort_unless($this->health->staffCanEdit(), 403);

        $changed = $this->health->save($student, Health::validated($request), $request->user());

        return redirect()->route('school.students.health', $student)
            ->with('status', $changed ? __('Health information saved.') : __('Nothing changed.'));
    }
}
