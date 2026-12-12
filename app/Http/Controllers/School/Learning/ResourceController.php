<?php

namespace App\Http\Controllers\School\Learning;

use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\LearningResource;
use App\Domains\Learning\Models\Lesson;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads of private files. The link is signed and short-lived, and the
 * user must still be allowed to see a lesson that uses the file.
 */
class ResourceController extends Controller
{
    public const LINK_MINUTES = 30;

    public static function url(LearningResource $resource): string
    {
        return URL::temporarySignedRoute('school.resources.download', now()->addMinutes(self::LINK_MINUTES), ['resource' => $resource->id]);
    }

    public function download(Request $request, LearningResource $resource): StreamedResponse
    {
        abort_unless(self::allows($request->user(), $resource), 403);

        return Storage::disk(LearningResource::DISK)->download($resource->storage_key, $resource->original_name);
    }

    /**
     * Whether the user may see a lesson that uses the file.
     */
    public static function allows(User $user, LearningResource $resource): bool
    {
        $courses = Course::whereHas('lessons.resources', fn (Builder $q) => $q->whereKey($resource->id))->get();

        if ($courses->contains(fn (Course $course) => Gate::forUser($user)->allows('manage', $course))) {
            return true;
        }

        $student = Student::where('user_id', $user->id)->first();

        if ($student === null) {
            return false;
        }

        return Lesson::visibleToStudents()
            ->whereHas('resources', fn (Builder $q) => $q->whereKey($resource->id))
            ->whereHas('module.course.sections.enrollments', fn (Builder $q) => $q
                ->where('student_id', $student->id)
                ->where('status', CourseEnrollment::ACTIVE))
            ->exists();
    }
}
