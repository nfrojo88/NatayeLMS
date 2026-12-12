<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Academics\Actions\EnrollStudent;
use App\Domains\Academics\Actions\MoveToSection;
use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Section;
use App\Domains\People\Actions\RecordStudentLeaving;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    public function store(Request $request, Student $student, EnrollStudent $enrollStudent): RedirectResponse
    {
        $data = $request->validate(['section_id' => ['required', 'integer', InSchool::exists('sections')]]);

        $enrollStudent->handle($student, Section::findOrFail($data['section_id']));

        return back()->with('status', __('Student enrolled.'));
    }

    public function move(Request $request, Student $student, MoveToSection $moveToSection): RedirectResponse
    {
        $data = $request->validate(['section_id' => ['required', 'integer', InSchool::exists('sections')]]);

        $enrollment = $student->enrollments()->where('status', EnrollmentStatus::Active)->first()
            ?? throw ValidationException::withMessages(['section_id' => __('This student has no active enrollment.')]);

        $moveToSection->handle($enrollment, Section::findOrFail($data['section_id']));

        return back()->with('status', __('Student moved to another section.'));
    }

    public function leave(Request $request, Student $student, RecordStudentLeaving $recordLeaving): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([StudentStatus::Transferred->value, StudentStatus::Withdrawn->value, StudentStatus::Graduated->value])],
            'reason' => ['required', 'string', 'max:255'],
            'date' => ['nullable', 'date'],
        ]);

        $recordLeaving->handle(
            $student,
            StudentStatus::from($data['status']),
            $data['reason'],
            isset($data['date']) ? Carbon::parse($data['date']) : null,
        );

        return back()->with('status', __('Student marked as :status.', ['status' => StudentStatus::from($data['status'])->label()]));
    }
}
