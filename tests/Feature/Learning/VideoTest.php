<?php

namespace Tests\Feature\Learning;

use App\Domains\Access\SystemRoles;
use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Video\Actions\SaveVideo;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Models\Video;
use App\Domains\Video\Models\VideoReport;
use App\Domains\Video\Models\VideoWatchProgress;
use App\Http\Controllers\School\VideoController;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class VideoTest extends TestCase
{
    use BuildsAssessmentClass;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();

        app(CurrentSchool::class)->run($this->school, function () {
            $this->course = app(CreateCourseForOffering::class)->handle($this->offering)->course;
            $this->course->update(['status' => 'published']);
        });
    }

    private function addYouTube(array $data = [], $as = null): Video
    {
        $this->actingInSchool($as ?? $this->teacher, $this->school)->post('/videos', $data + [
            'title' => 'Fractions explained',
            'video_provider' => 'youtube',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10',
            'visibility' => 'school',
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);

        return Video::latest('id')->firstOrFail();
    }

    private function publish(Video $video): Video
    {
        $this->actingInSchool($this->teacher, $this->school)->post("/videos/{$video->id}/publish", ['publish' => 1])->assertSessionHasNoErrors();
        $this->inSchool($this->school);

        return $video->refresh();
    }

    private function videoLesson(Video $video, bool $published = true): Lesson
    {
        return app(CurrentSchool::class)->run($this->school, function () use ($video, $published) {
            $module = $this->course->modules()->create(['title' => 'Unit 1', 'sequence' => 1, 'is_published' => true]);

            return $module->lessons()->create([
                'title' => 'Watch this', 'content_type' => 'video', 'video_id' => $video->id, 'sequence' => 1,
                'is_published' => $published, 'published_at' => $published ? now() : null,
            ]);
        });
    }

    public function test_youtube_addresses_are_parsed(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/watch?feature=share&v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ?t=3',
            'https://m.youtube.com/shorts/dQw4w9WgXcQ',
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            'dQw4w9WgXcQ',
        ] as $url) {
            $this->assertSame('dQw4w9WgXcQ', SaveVideo::youtubeId($url), $url);
        }

        foreach (['https://vimeo.com/123', 'https://evil.test/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)', ''] as $url) {
            $this->assertNull(SaveVideo::youtubeId($url), $url);
        }
    }

    public function test_teacher_adds_a_youtube_video_and_students_see_it_once_published(): void
    {
        $video = $this->addYouTube(['subject_id' => $this->offering->subject_id, 'topic' => 'Halves']);

        $this->assertSame('dQw4w9WgXcQ', $video->provider_video_id);
        $this->assertSame(VideoStatus::Draft, $video->status);
        $this->assertSame('Halves', $video->metadata->topic);

        $this->actingInSchool($this->studentUser, $this->school)->get('/videos')->assertOk()->assertDontSee('Fractions explained');
        $this->actingInSchool($this->studentUser, $this->school)->get("/videos/{$video->id}")->assertForbidden();

        $this->publish($video);

        $this->actingInSchool($this->studentUser, $this->school)->get('/videos')->assertOk()->assertSee('Fractions explained');
        $this->actingInSchool($this->studentUser, $this->school)->get("/videos/{$video->id}")
            ->assertOk()->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);

        // Filters.
        $this->actingInSchool($this->studentUser, $this->school)->get('/videos?q=Halves')->assertSee('Fractions explained');
        $this->actingInSchool($this->studentUser, $this->school)->get('/videos?q=Algebra')->assertDontSee('Fractions explained');
    }

    public function test_only_staff_with_permission_add_or_change_videos(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->get('/videos/create')->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->post('/videos', [
            'title' => 'x', 'video_provider' => 'youtube', 'youtube_url' => 'dQw4w9WgXcQ', 'visibility' => 'school',
        ])->assertForbidden();

        $video = $this->addYouTube();

        // Another teacher cannot edit it; the admin (moderator) can.
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/videos/{$video->id}/edit")->assertForbidden();
        $this->actingInSchool($this->otherTeacher, $this->school)->delete("/videos/{$video->id}")->assertForbidden();
        $this->actingInSchool($this->admin, $this->school)->get("/videos/{$video->id}/edit")->assertOk();
    }

    public function test_invalid_youtube_address_is_refused(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->post('/videos', [
            'title' => 'Bad', 'video_provider' => 'youtube', 'youtube_url' => 'https://example.com/video', 'visibility' => 'school',
        ])->assertSessionHasErrors('youtube_url');

        $this->inSchool($this->school);
        $this->assertSame(0, Video::count());
    }

    public function test_uploaded_video_is_stored_privately_and_streamed_through_a_signed_link(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->post('/videos', [
            'title' => 'Lab safety',
            'video_provider' => 'upload',
            'file' => UploadedFile::fake()->createWithContent('safety.mp4', file_get_contents(database_path('seeders/files/demo-counting.mp4'))),
            'visibility' => 'school',
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $video = Video::sole();
        $this->assertStringStartsWith("schools/{$this->school->id}/videos/", $video->storage_key);
        Storage::disk('local')->assertExists($video->storage_key);
        $this->publish($video);

        $this->actingInSchool($this->studentUser, $this->school)->get("/videos/{$video->id}/stream")->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get(VideoController::streamUrl($video))
            ->assertOk()->assertHeader('Content-Type', 'video/mp4');

        // Byte ranges, so players can seek.
        $this->actingInSchool($this->studentUser, $this->school)
            ->get(VideoController::streamUrl($video), ['Range' => 'bytes=0-99'])
            ->assertStatus(206);

        // A non-video file is refused.
        $this->actingInSchool($this->teacher, $this->school)->post('/videos', [
            'title' => 'Not a video', 'video_provider' => 'upload', 'visibility' => 'school',
            'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        // Removing the video deletes the file.
        $this->actingInSchool($this->teacher, $this->school)->delete("/videos/{$video->id}")->assertRedirect('/videos');
        Storage::disk('local')->assertMissing($video->storage_key);
    }

    public function test_lessons_only_video_is_hidden_from_the_library_but_plays_in_the_lesson(): void
    {
        $video = $this->publish($this->addYouTube(['visibility' => 'private']));
        $lesson = $this->videoLesson($video);

        $this->actingInSchool($this->studentUser, $this->school)->get('/videos')->assertDontSee('Fractions explained');
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/lessons/{$lesson->id}")
            ->assertOk()->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
        $this->actingInSchool($this->studentUser, $this->school)->get("/videos/{$video->id}")->assertOk();

        // A student who is not in the course cannot open it.
        $outsider = $this->enrolledStudent($this->school, $this->section($this->school, $this->year, 2), User::factory()->create());
        $this->actingInSchool($outsider->user, $this->school)->get("/videos/{$video->id}")->assertForbidden();
    }

    public function test_teacher_adds_a_video_to_a_lesson(): void
    {
        $video = $this->addYouTube();
        $module = app(CurrentSchool::class)->run($this->school, fn () => $this->course->modules()->create(['title' => 'Unit 1', 'sequence' => 1]));

        // Draft videos cannot be used, and a video lesson needs a video.
        $this->actingInSchool($this->teacher, $this->school)->post("/modules/{$module->id}/lessons", [
            'title' => 'Watch', 'content_type' => 'video',
        ])->assertSessionHasErrors('video_id');
        $this->actingInSchool($this->teacher, $this->school)->post("/modules/{$module->id}/lessons", [
            'title' => 'Watch', 'content_type' => 'video', 'video_id' => $video->id,
        ])->assertSessionHasErrors('video_id');

        $this->publish($video);
        $this->actingInSchool($this->teacher, $this->school)->post("/modules/{$module->id}/lessons", [
            'title' => 'Watch', 'content_type' => 'video', 'video_id' => $video->id,
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertSame($video->id, Lesson::sole()->video_id);

        // A video used in a lesson cannot be deleted.
        $this->actingInSchool($this->teacher, $this->school)->delete("/videos/{$video->id}")->assertSessionHasErrors('video');
    }

    public function test_reports_block_and_restore(): void
    {
        $video = $this->publish($this->addYouTube());
        $lesson = $this->videoLesson($video);

        $this->actingInSchool($this->studentUser, $this->school)->post("/videos/{$video->id}/report", [
            'reason' => 'inaccurate', 'details' => 'The numbers are wrong at 1:20',
        ])->assertSessionHasNoErrors();
        $this->actingInSchool($this->studentUser, $this->school)->post("/videos/{$video->id}/report", ['reason' => 'other'])
            ->assertSessionHasErrors('reason');

        // Teachers cannot moderate.
        $this->actingInSchool($this->teacher, $this->school)->get('/videos/moderation')->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->post("/videos/{$video->id}/block", ['blocked_reason' => 'x'])->assertForbidden();

        $this->actingInSchool($this->admin, $this->school)->get('/videos/moderation')->assertOk()->assertSee('The numbers are wrong at 1:20');
        $this->actingInSchool($this->admin, $this->school)->post("/videos/{$video->id}/block", ['blocked_reason' => 'Under review'])
            ->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertSame(VideoStatus::Blocked, $video->refresh()->status);
        $this->assertSame(VideoReport::BLOCKED, VideoReport::sole()->status);

        $this->actingInSchool($this->studentUser, $this->school)->get('/videos')->assertDontSee('Fractions explained');
        $this->actingInSchool($this->studentUser, $this->school)->get("/videos/{$video->id}")->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/lessons/{$lesson->id}")
            ->assertOk()->assertSee('This video is not available right now.')->assertDontSee('youtube-nocookie.com', false);

        // The creator cannot republish a blocked video.
        $this->actingInSchool($this->teacher, $this->school)->post("/videos/{$video->id}/publish", ['publish' => 1])->assertSessionHasErrors('video');

        $this->actingInSchool($this->admin, $this->school)->post("/videos/{$video->id}/restore")->assertSessionHasNoErrors();
        $this->inSchool($this->school);
        $this->assertSame(VideoStatus::Published, $video->refresh()->status);
    }

    public function test_dismissing_a_report(): void
    {
        $video = $this->publish($this->addYouTube());
        $this->actingInSchool($this->studentUser, $this->school)->post("/videos/{$video->id}/report", ['reason' => 'other']);
        $this->inSchool($this->school);
        $report = VideoReport::sole();

        $this->actingInSchool($this->admin, $this->school)->post("/videos/reports/{$report->id}/dismiss", ['resolution_note' => 'Fine'])
            ->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertSame(VideoReport::DISMISSED, $report->refresh()->status);
        $this->assertSame(VideoStatus::Published, $video->refresh()->status);
    }

    public function test_watch_progress_is_saved_and_completes_at_ninety_percent(): void
    {
        $video = $this->publish($this->addYouTube());
        app(CurrentSchool::class)->run($this->school, fn () => $video->update(['duration_seconds' => 100]));

        $this->actingInSchool($this->studentUser, $this->school)->postJson("/videos/{$video->id}/progress", ['position' => 40])
            ->assertOk()->assertJson(['position' => 40, 'completed' => false]);
        $this->actingInSchool($this->studentUser, $this->school)->postJson("/videos/{$video->id}/progress", ['position' => 500])
            ->assertOk()->assertJson(['position' => 100, 'completed' => true]);

        $this->inSchool($this->school);
        $this->assertSame(1, VideoWatchProgress::count());

        // Going back does not undo completion.
        $this->actingInSchool($this->studentUser, $this->school)->postJson("/videos/{$video->id}/progress", ['position' => 5])
            ->assertJson(['completed' => true]);
    }

    public function test_videos_do_not_leak_between_schools(): void
    {
        $video = $this->publish($this->addYouTube());

        $other = School::factory()->create();
        $outsider = $this->memberOf($other, SystemRoles::SCHOOL_ADMIN);

        $this->actingInSchool($outsider, $other)->get('/videos')->assertOk()->assertDontSee('Fractions explained');
        $this->actingInSchool($outsider, $other)->get("/videos/{$video->id}")->assertNotFound();
        $this->actingInSchool($outsider, $other)->get(VideoController::streamUrl($video))->assertNotFound();
    }
}
