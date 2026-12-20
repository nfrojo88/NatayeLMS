<?php

namespace App\Http\Controllers\School\Learning;

use App\Domains\Learning\Actions\PublishLesson;
use App\Domains\Learning\Actions\StoreLearningResource;
use App\Domains\Learning\Enums\LessonContentType;
use App\Domains\Learning\LessonCheck;
use App\Domains\Learning\Models\CourseModule;
use App\Domains\Learning\Models\LearningResource;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonQuestion;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Models\Video;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\VideoController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function create(CourseModule $module): View
    {
        $this->authorize('manage', $module->course);

        return view('school.lessons.form', ['module' => $module->load('course'), 'lesson' => new Lesson, 'videos' => $this->videoChoices(null)]);
    }

    public function store(Request $request, CourseModule $module): RedirectResponse
    {
        $this->authorize('manage', $module->course);

        $lesson = $module->lessons()->create($this->validated($request) + [
            'sequence' => (int) $module->lessons()->max('sequence') + 1,
        ]);

        return redirect()->route('school.lessons.edit', $lesson)->with('status', __('Lesson saved as a draft. Attach files or publish it.'));
    }

    public function edit(Lesson $lesson): View
    {
        $this->authorize('manage', $lesson->module->course);

        return view('school.lessons.form', [
            'module' => $lesson->module->load('course'),
            'lesson' => $lesson->load(['resources', 'video', 'questions']),
            'videos' => $this->videoChoices($lesson->video_id),
            'checkStats' => app(LessonCheck::class)->stats($lesson),
        ]);
    }

    /**
     * Add a check-your-understanding question (Decision #121).
     */
    public function storeQuestion(Request $request, Lesson $lesson, LessonCheck $check): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $check->addQuestion($lesson, $request->validate([
            'question_text' => ['required', 'string', 'max:2000'],
            'options' => ['required', 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct' => ['required', 'string', 'max:2'],
            'explanation' => ['nullable', 'string', 'max:2000'],
        ]));

        return redirect()->to(route('school.lessons.edit', $lesson).'#check')->with('status', __('Question added.'));
    }

    public function destroyQuestion(Lesson $lesson, LessonQuestion $question): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);
        abort_unless($question->lesson_id === $lesson->id, 404);

        $question->delete();

        return redirect()->to(route('school.lessons.edit', $lesson).'#check')->with('status', __('Question removed.'));
    }

    public function update(Request $request, Lesson $lesson): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $lesson->update($this->validated($request) + $request->validate([
            'sequence' => ['required', 'integer', 'min:1', 'max:1000'],
        ]));

        return back()->with('status', __('Lesson saved.'));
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

        return redirect()->route('school.courses.show', $course)->with('status', __('Lesson removed.'));
    }

    public function storeResource(Request $request, Lesson $lesson, StoreLearningResource $store): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:'.implode(',', StoreLearningResource::EXTENSIONS), 'max:'.StoreLearningResource::MAX_KILOBYTES],
            'resource_title' => ['nullable', 'string', 'max:255'],
        ]);

        $lesson->resources()->attach($store->handle($data['file'], $data['resource_title'] ?? null));

        return back()->with('status', __('File attached.'));
    }

    public function destroyResource(Lesson $lesson, LearningResource $resource): RedirectResponse
    {
        $this->authorize('manage', $lesson->module->course);

        $lesson->resources()->detach($resource);
        $this->deleteIfUnused($resource);

        return back()->with('status', __('File removed.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'video_id' => ['nullable', 'required_if:content_type,video', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'content_type' => ['required', Rule::enum(LessonContentType::class)],
            'content_body' => ['nullable', 'string', 'max:100000'],
            'external_url' => ['nullable', 'required_if:content_type,link', 'url:http,https', 'max:2048'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);

        if (filled($data['video_id'] ?? null)) {
            $usable = VideoController::libraryQuery($request->user())
                ->where('status', VideoStatus::Published)
                ->whereKey($data['video_id'])
                ->exists();

            if (! $usable) {
                throw ValidationException::withMessages(['video_id' => __('Choose a published video from your school library.')]);
            }
        }

        return $data + ['content_body' => null, 'external_url' => null, 'estimated_minutes' => null, 'video_id' => null];
    }

    /**
     * Published videos the teacher may add to a lesson, plus the one already chosen.
     *
     * @return Collection<int, Video>
     */
    private function videoChoices(?int $currentId): Collection
    {
        return VideoController::libraryQuery(request()->user())
            ->where(fn ($q) => $q->where('status', VideoStatus::Published)->when($currentId, fn ($q) => $q->orWhere('id', $currentId)))
            ->orderBy('title')
            ->get(['id', 'title', 'status', 'video_provider']);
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
