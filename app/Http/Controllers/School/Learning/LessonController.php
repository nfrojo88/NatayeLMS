<?php

namespace App\Http\Controllers\School\Learning;

use App\Domains\Learning\Actions\PublishLesson;
use App\Domains\Learning\Actions\StoreLearningResource;
use App\Domains\Learning\Enums\LessonContentType;
use App\Domains\Learning\Models\CourseModule;
use App\Domains\Learning\Models\LearningResource;
use App\Domains\Learning\Models\Lesson;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function create(CourseModule $module): View
    {
        $this->authorize('manage', $module->course);

        return view('school.lessons.form', ['module' => $module->load('course'), 'lesson' => new Lesson]);
    }

    public function store(Request $request, CourseModule $module): RedirectResponse
    {
        $this->authorize('manage', $module->course);

        $lesson = $module->lessons()->create($this->validated($request) + [
            'sequence' => (int) $module->lessons()->max('sequence') + 1,
        ]);

        return redirect()->route('school.lessons.edit', $lesson)->with('status', 'Lesson saved as a draft. Attach files or publish it.');
    }

    public function edit(Lesson $lesson): View
    {
        $this->authorize('manage', $lesson->module->course);

        return view('school.lessons.form', [
            'module' => $lesson->module->load('course'),
            'lesson' => $lesson->load('resources'),
        ]);
    }

    public function update(Request $request, Lesson $lesson): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $lesson->update($this->validated($request) + $request->validate([
            'sequence' => ['required', 'integer', 'min:1', 'max:1000'],
        ]));

        return back()->with('status', 'Lesson saved.');
    }

    public function publish(Request $request, Lesson $lesson, PublishLesson $publishLesson): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $publish = $request->boolean('publish');
        $publishLesson->handle($lesson, $publish);

        return back()->with('status', $publish ? 'Lesson published.' : 'Lesson unpublished.');
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        $this->authorize('manage', $course = $lesson->module->course);

        DB::transaction(function () use ($lesson) {
            $resources = $lesson->resources()->get();
            $lesson->delete();
            $resources->each(fn (LearningResource $r) => $this->deleteIfUnused($r));
        });

        return redirect()->route('school.courses.show', $course)->with('status', 'Lesson removed.');
    }

    public function storeResource(Request $request, Lesson $lesson, StoreLearningResource $store): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:'.implode(',', StoreLearningResource::EXTENSIONS), 'max:'.StoreLearningResource::MAX_KILOBYTES],
            'resource_title' => ['nullable', 'string', 'max:255'],
        ]);

        $lesson->resources()->attach($store->handle($data['file'], $data['resource_title'] ?? null));

        return back()->with('status', 'File attached.');
    }

    public function destroyResource(Lesson $lesson, LearningResource $resource): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $lesson->resources()->detach($resource);
        $this->deleteIfUnused($resource);

        return back()->with('status', 'File removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content_type' => ['required', Rule::enum(LessonContentType::class)],
            'content_body' => ['nullable', 'string', 'max:100000'],
            'external_url' => ['nullable', 'required_if:content_type,link', 'url:http,https', 'max:2048'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);

        return $data + ['content_body' => null, 'external_url' => null, 'estimated_minutes' => null];
    }

    private function deleteIfUnused(LearningResource $resource): void
    {
        if ($resource->lessons()->exists()) {
            return;
        }

        Storage::disk(LearningResource::DISK)->delete($resource->storage_key);
        $resource->delete();
    }
}
