<?php

namespace App\Domains\Video\Policies;

use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\Lesson;
use App\Domains\People\Models\Student;
use App\Domains\Video\Enums\VideoVisibility;
use App\Domains\Video\Models\Video;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Who may watch or change a video. Published school videos are open to the
 * school's members; "lessons only" videos to staff who manage videos and to
 * students enrolled in a course whose visible lesson uses the video.
 * Drafts and blocked videos only to their creator and moderators.
 */
class VideoPolicy
{
    public function view(User $user, Video $video): bool
    {
        if ($this->manage($user, $video)) {
            return true;
        }

        if (! $video->isPublished()) {
            return false;
        }

        if ($video->visibility === VideoVisibility::School || Gate::forUser($user)->allows('videos.manage')) {
            return true;
        }

        $student = Student::where('user_id', $user->id)->first();

        return $student !== null && Lesson::visibleToStudents()
            ->where('video_id', $video->id)
            ->whereHas('module.course.sections.enrollments', fn (Builder $q) => $q
                ->where('student_id', $student->id)
                ->where('status', CourseEnrollment::ACTIVE))
            ->exists();
    }

    public function manage(User $user, Video $video): bool
    {
        return Gate::forUser($user)->allows('videos.moderate')
            || (Gate::forUser($user)->allows('videos.manage') && $video->created_by_user_id === $user->id);
    }

    public function moderate(User $user, ?Video $video = null): bool
    {
        return Gate::forUser($user)->allows('videos.moderate');
    }
}
