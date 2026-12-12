<?php

namespace App\Http\Controllers\School\Academics;

use App\Domains\Academics\Actions\SaveClassOffering;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Academics\Models\Term;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\Rules\InSchool;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OfferingController extends Controller
{
    public function store(Request $request, Section $section, SaveClassOffering $save): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', 'integer', InSchool::exists('subjects')],
            'term_id' => ['nullable', 'integer', InSchool::exists('terms')],
            'teacher_membership_id' => ['nullable', 'integer', InSchool::exists('school_memberships')],
        ]);

        $save->create(
            $section,
            Subject::findOrFail($data['subject_id']),
            isset($data['term_id']) ? Term::findOrFail($data['term_id']) : null,
            isset($data['teacher_membership_id']) ? SchoolMembership::findOrFail($data['teacher_membership_id']) : null,
        );

        return back()->with('status', __('Subject added to the section.'));
    }

    public function updateTeacher(Request $request, ClassOffering $offering, SaveClassOffering $save): RedirectResponse
    {
        $data = $request->validate([
            'teacher_membership_id' => ['nullable', 'integer', InSchool::exists('school_memberships')],
        ]);

        $save->assignTeacher(
            $offering,
            isset($data['teacher_membership_id']) ? SchoolMembership::findOrFail($data['teacher_membership_id']) : null,
        );

        return back()->with('status', __('Teacher assignment saved.'));
    }

    public function destroy(ClassOffering $offering): RedirectResponse
    {
        if (TimetableEntry::where('class_offering_id', $offering->id)->exists()) {
            throw ValidationException::withMessages(['offering' => __('Remove this subject\'s timetable periods first.')]);
        }

        $offering->delete();

        return back()->with('status', __('Subject removed from the section.'));
    }
}
