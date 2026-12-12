<?php

namespace App\Http\Controllers\School\Learning;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Enums\CourseStatus;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\CourseModule;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(CurrentSchool $currentSchool): View
    {
        abort_unless(Gate::any(['courses.manage', 'courses.manage_all']), 403);

        $membershipId = $currentSchool->membership()->id;

        return view('school.courses.index', [
            'courses' => Course::query()
                ->when(Gate::denies('courses.manage_all'), fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('created_by_membership_id', $membershipId)
                    ->orWhereHas('sections.offering', fn (Builder $o) => $o->where('teacher_membership_id', $membershipId))))
                ->with(['subject', 'grade', 'sections.offering.section.grade'])
                ->withCount(['modules', 'lessons'])
                ->orderBy('title')
                ->get(),
        ]);
    }

    /**
     * Give a class a course (new, or shared with other sections).
     */
    public function storeForOffering(Request $request, ClassOffering $offering, CreateCourseForOffering $create): RedirectResponse
    {
        $this->authorize('teach', $offering);

        $data = $request->validate([
            'course_id' => ['nullable', 'integer', InSchool::exists('courses')],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $course = isset($data['course_id']) ? Course::findOrFail($data['course_id']) : null;
        $courseSection = $create->handle($offering, $course, $data['title'] ?? null);

        return redirect()->route('school.courses.show', $courseSection->course_id)->with('status', __('Course ready. Add modules and lessons.'));
    }

    public function show(Course $course): View
    {
        $this->authorize('manage', $course);

        $course->load([
            'subject', 'grade',
            'sections.offering.section.grade',
            'modules.lessons' => fn ($q) => $q->withCount('resources'),
        ]);

        return view('school.courses.show', ['course' => $course]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $this->authorize('manage', $course);

        $course->update($request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(CourseStatus::class)],
        ]));

        return back()->with('status', __('Course updated.'));
    }

    public function storeModule(Request $request, Course $course): RedirectResponse
    {
        $this->authorize('manage', $course);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $course->modules()->create($data + ['sequence' => (int) $course->modules()->max('sequence') + 1]);

        return back()->with('status', __('Module added.'));
    }

    public function updateModule(Request $request, CourseModule $module): RedirectResponse
    {
        $this->authorize('manage', $module->course);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sequence' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_published' => ['boolean'],
        ]);

        $module->update($data + ['is_published' => $request->boolean('is_published')]);

        return back()->with('status', __('Module saved.'));
    }

    public function destroyModule(CourseModule $module): RedirectResponse
    {
        $this->authorize('manage', $module->course);

        abort_if($module->lessons()->exists(), 422, 'Remove the lessons in this module first.');

        $module->delete();

        return back()->with('status', __('Module removed.'));
    }
}
