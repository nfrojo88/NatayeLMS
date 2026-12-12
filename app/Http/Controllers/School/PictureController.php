<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Media\StoreImage;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Student photos and the school logo. Both live on the private disk.
 * A photo is shown to staff who can see student records, the student's
 * teachers, the student and their verified guardians; the logo to members of the school.
 */
class PictureController extends Controller
{
    public function __construct(
        private readonly StoreImage $images,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public static function canSeePhoto(Request $request, Student $student): bool
    {
        $membership = app(CurrentSchool::class)->membership();

        return Gate::allows('students.view')
            || ($student->user_id !== null && $student->user_id === $request->user()->id)
            || ($membership !== null && ClassOffering::where('teacher_membership_id', $membership->id)
                ->whereIn('section_id', Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->select('section_id'))
                ->exists())
            || app(GuardianAccess::class)->link($request->user(), $student) !== null;
    }

    public function photo(Request $request, Student $student): BinaryFileResponse
    {
        abort_unless($student->photo_path !== null && self::canSeePhoto($request, $student), 404);

        return StoreImage::response($student->photo_path);
    }

    public function storePhoto(Request $request, Student $student): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'file', 'mimes:'.implode(',', StoreImage::EXTENSIONS), 'max:'.StoreImage::MAX_KILOBYTES]]);

        $old = $student->photo_path;
        $student->update(['photo_path' => $this->images->handle($request->file('photo'), "schools/{$student->school_id}/students/photos", 600)]);
        $this->images->delete($old);

        return back()->with('status', __('Photo saved.'));
    }

    public function destroyPhoto(Student $student): RedirectResponse
    {
        $this->images->delete($student->photo_path);
        $student->update(['photo_path' => null]);

        return back()->with('status', __('Photo removed.'));
    }

    public function logo(): BinaryFileResponse
    {
        $school = $this->currentSchool->require();
        abort_if($school->logo_path === null, 404);

        return StoreImage::response($school->logo_path);
    }

    public function storeLogo(Request $request): RedirectResponse
    {
        $request->validate(['logo' => ['required', 'file', 'mimes:'.implode(',', StoreImage::EXTENSIONS), 'max:'.StoreImage::MAX_KILOBYTES]]);

        $school = $this->currentSchool->require();
        $old = $school->logo_path;
        $school->update(['logo_path' => $this->images->handle($request->file('logo'), "schools/{$school->id}/logo", 400)]);
        $this->images->delete($old);

        return back()->with('status', __('Logo saved.'));
    }

    public function destroyLogo(): RedirectResponse
    {
        $school = $this->currentSchool->require();
        $this->images->delete($school->logo_path);
        $school->update(['logo_path' => null]);

        return back()->with('status', __('Logo removed.'));
    }
}
