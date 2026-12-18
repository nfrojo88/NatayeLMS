<?php

namespace App\Http\Controllers\Platform;

use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyLesson;
use App\Domains\Video\Actions\SaveVideo;
use App\Domains\Video\Enums\VideoProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Nataye admin: the academy's courses and their video lessons (Decision #112).
 */
class AcademyCourseController extends Controller
{
    public function index(): View
    {
        return view('platform.academy.courses', [
            'courses' => AcademyCourse::withCount('lessons')->orderBy('exam_level')->orderBy('subject')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $course = AcademyCourse::create($this->courseData($request) + ['created_by_user_id' => $request->user()->id]);

        return redirect()->route('platform.academy.courses.show', $course)->with('status', __('Course created. Add its lessons, then publish it.'));
    }

    public function show(AcademyCourse $course): View
    {
        return view('platform.academy.course', ['course' => $course, 'lessons' => $course->lessons()->get()]);
    }

    public function update(Request $request, AcademyCourse $course): RedirectResponse
    {
        $data = $this->courseData($request) + ['is_published' => $request->boolean('is_published')];
        if ($data['is_published'] && ! $course->lessons()->exists()) {
            throw ValidationException::withMessages(['is_published' => __('Add at least one lesson before publishing.')]);
        }
        $course->update($data);

        return back()->with('status', __('Course saved.'));
    }

    public function destroy(AcademyCourse $course): RedirectResponse
    {
        abort_if($course->is_published, 422, __('Unpublish the course before deleting it.'));
        foreach ($course->lessons()->whereNotNull('storage_key')->pluck('storage_key') as $key) {
            Storage::disk(AcademyLesson::DISK)->delete($key);
        }
        $course->delete();

        return redirect()->route('platform.academy.courses.index')->with('status', __('Course deleted.'));
    }

    public function storeLesson(Request $request, AcademyCourse $course): RedirectResponse
    {
        $lesson = new AcademyLesson(['academy_course_id' => $course->id, 'sequence' => (int) $course->lessons()->max('sequence') + 1]);
        $this->saveLesson($request, $lesson);

        return redirect()->route('platform.academy.lessons.edit', $lesson)->with('status', __('Lesson added.'));
    }

    public function editLesson(AcademyLesson $lesson): View
    {
        $lesson->load('course');

        return view('platform.academy.lesson', [
            'lesson' => $lesson,
            'streamUrl' => $lesson->storage_key ? URL::temporarySignedRoute('platform.academy.lessons.stream', now()->addHours(3), ['lesson' => $lesson->id]) : null,
        ]);
    }

    public function updateLesson(Request $request, AcademyLesson $lesson): RedirectResponse
    {
        $this->saveLesson($request, $lesson);

        return back()->with('status', __('Lesson saved.'));
    }

    public function destroyLesson(AcademyLesson $lesson): RedirectResponse
    {
        $course = $lesson->course;
        if ($course->is_published && $course->lessons()->count() === 1) {
            throw ValidationException::withMessages(['lesson' => __('A published course needs at least one lesson.')]);
        }
        if ($lesson->storage_key) {
            Storage::disk(AcademyLesson::DISK)->delete($lesson->storage_key);
        }
        $lesson->delete();

        return redirect()->route('platform.academy.courses.show', $course)->with('status', __('Lesson deleted.'));
    }

    public function stream(AcademyLesson $lesson): BinaryFileResponse
    {
        $disk = Storage::disk(AcademyLesson::DISK);
        abort_unless($lesson->storage_key && $disk->exists($lesson->storage_key), 404);

        return response()->file($disk->path($lesson->storage_key), ['Content-Type' => $lesson->mime_type ?? 'video/mp4', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** @return array<string, mixed> */
    private function courseData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'exam_level' => ['required', Rule::enum(ExamLevel::class)],
            'subject' => ['required', 'string', 'max:60'],
            'language_code' => ['required', Rule::in(['en', 'am'])],
            'is_free' => ['nullable', 'boolean'],
        ]);

        return ['subject' => trim($data['subject']), 'is_free' => $request->boolean('is_free')] + $data;
    }

    private function saveLesson(Request $request, AcademyLesson $lesson): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:20000'],
            'video' => ['required', Rule::in(['none', 'youtube', 'upload'])],
            'youtube_url' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'max:'.SaveVideo::MAX_KILOBYTES],
            'sequence' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_free' => ['nullable', 'boolean'],
        ]);
        $old = $lesson->storage_key;
        $source = match ($data['video']) {
            'none' => ['video_provider' => null, 'provider_video_id' => null, 'storage_key' => null, 'original_filename' => null, 'mime_type' => null, 'file_size' => null],
            'youtube' => ['video_provider' => VideoProvider::YouTube, 'provider_video_id' => SaveVideo::youtubeId($data['youtube_url'] ?? null)
                ?? throw ValidationException::withMessages(['youtube_url' => __('Enter a YouTube video address, for example https://www.youtube.com/watch?v=…')]),
                'storage_key' => null, 'original_filename' => null, 'mime_type' => null, 'file_size' => null],
            'upload' => $this->upload($request->file('file'), $lesson),
        };

        $lesson->fill([
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'is_free' => $request->boolean('is_free'),
        ] + (isset($data['sequence']) ? ['sequence' => $data['sequence']] : []) + $source)->save();

        if ($old !== null && $old !== $lesson->storage_key) {
            Storage::disk(AcademyLesson::DISK)->delete($old);
        }
    }

    /** @return array<string, mixed> */
    private function upload(?UploadedFile $file, AcademyLesson $lesson): array
    {
        if ($file === null) {
            if ($lesson->storage_key !== null) {
                return ['video_provider' => VideoProvider::Upload, 'provider_video_id' => null];
            }
            throw ValidationException::withMessages(['file' => __('Choose a video file to upload.')]);
        }
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();
        if (! in_array($extension, SaveVideo::EXTENSIONS, true) || ! (str_starts_with($mime, 'video/') || $mime === 'application/mp4')) {
            throw ValidationException::withMessages(['file' => __('Upload an MP4 or WebM video.')]);
        }

        return [
            'video_provider' => VideoProvider::Upload,
            'provider_video_id' => null,
            'storage_key' => $file->storeAs('academy/lessons', Str::uuid().'.'.$extension, AcademyLesson::DISK),
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $extension === 'webm' ? 'video/webm' : 'video/mp4',
            'file_size' => $file->getSize(),
        ];
    }
}
