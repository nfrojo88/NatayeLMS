<?php

namespace App\Http\Controllers\School\Academics;

use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', InSchool::exists('academic_years')],
            'grade_id' => ['required', 'integer', InSchool::exists('grades')],
            'name' => ['required', 'string', 'max:20', Rule::unique('sections')->where(fn ($q) => $q
                ->where('academic_year_id', $request->integer('academic_year_id'))
                ->where('grade_id', $request->integer('grade_id')))],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $section = Section::create($data);

        return redirect()->route('school.academics.sections.show', $section)->with('status', __('Section created.'));
    }

    public function show(Section $section): View
    {
        $section->load(['grade', 'academicYear.terms', 'homeroomTeacher.user']);

        return view('school.academics.sections.show', [
            'section' => $section,
            'roster' => $section->activeEnrollments()->with('student')->get()->sortBy(fn ($e) => $e->student->last_name.' '.$e->student->first_name),
            'offerings' => $section->offerings()->with(['subject', 'term', 'teacher.user'])->get()->sortBy('subject.name'),
            'subjects' => Subject::where('status', 'active')->orderBy('name')->get(),
            'teachers' => self::teacherOptions(),
        ]);
    }

    /**
     * Choose the section's homeroom teacher, or none (Decision #93).
     */
    public function updateHomeroom(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate(['homeroom_membership_id' => ['nullable', 'integer']]);
        $id = $data['homeroom_membership_id'] ?? null;

        if ($id !== null && ! self::teacherOptions()->contains('id', $id)) {
            throw ValidationException::withMessages(['homeroom_membership_id' => __('Choose a member of staff with the Teacher role.')]);
        }

        $section->update(['homeroom_membership_id' => $id]);

        return back()->with('status', __('Homeroom teacher saved.'));
    }

    /**
     * Staff who can be assigned to teach: active or invited members with the Teacher role.
     *
     * @return Collection<int, SchoolMembership>
     */
    public static function teacherOptions(): Collection
    {
        return SchoolMembership::query()
            ->where('membership_status', '!=', MembershipStatus::Suspended)
            ->whereHas('roles', fn (Builder $q) => $q->where('code', SystemRoles::TEACHER))
            ->with('user')
            ->get()
            ->sortBy('user.name');
    }
}
