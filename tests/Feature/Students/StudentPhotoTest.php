<?php

namespace Tests\Feature\Students;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class StudentPhotoTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
    }

    private function picture(int $width, int $height, string $name = 'photo.png'): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 50, 50));
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
    }

    public function test_photo_is_scaled_stored_privately_and_shown_only_to_allowed_people(): void
    {
        $this->actingInSchool($this->admin, $this->school)
            ->post("/students/{$this->student->id}/photo", ['photo' => $this->picture(2000, 1000)])
            ->assertSessionHasNoErrors();

        $path = $this->student->refresh()->photo_path;
        $this->assertStringStartsWith("schools/{$this->school->id}/students/photos/", $path);
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([600, 300], [$width, $height]);

        // Their teacher, the student and a verified guardian may see it; another teacher may not.
        $this->actingInSchool($this->teacher, $this->school)->get("/students/{$this->student->id}/photo")->assertOk();
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/students/{$this->student->id}/photo")->assertNotFound();
        $this->actingInSchool($this->studentUser, $this->school)->get("/students/{$this->student->id}/photo")->assertOk();

        $parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);
        $link = app(CurrentSchool::class)->run($this->school, function () use ($parent) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $parent->id]);

            return $link;
        });
        $this->actingInSchool($parent, $this->school)->get("/students/{$this->student->id}/photo")->assertNotFound();
        app(CurrentSchool::class)->run($this->school, fn () => $link->update(['verified_at' => now()]));
        $this->actingInSchool($parent, $this->school)->get("/students/{$this->student->id}/photo")->assertOk();

        // A classmate may not.
        $classmateUser = User::factory()->create();
        $this->enrolledStudent($this->school, $this->section, $classmateUser);
        $this->actingInSchool($classmateUser, $this->school)->get("/students/{$this->student->id}/photo")->assertNotFound();

        // Replacing the photo deletes the old file; removing clears it.
        $this->actingInSchool($this->admin, $this->school)->post("/students/{$this->student->id}/photo", ['photo' => $this->picture(100, 100)]);
        Storage::disk('local')->assertMissing($path);
        $this->actingInSchool($this->admin, $this->school)->delete("/students/{$this->student->id}/photo");
        $this->assertNull($this->student->refresh()->photo_path);
    }

    public function test_only_student_managers_upload_and_only_pictures_are_accepted(): void
    {
        $this->actingInSchool($this->teacher, $this->school)
            ->post("/students/{$this->student->id}/photo", ['photo' => $this->picture(50, 50)])->assertForbidden();

        $this->actingInSchool($this->admin, $this->school)
            ->post("/students/{$this->student->id}/photo", ['photo' => UploadedFile::fake()->createWithContent('fake.png', 'not an image')])
            ->assertSessionHasErrors('photo');
    }

    public function test_school_logo(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->post('/school/logo', ['logo' => $this->picture(50, 50)])->assertForbidden();

        $this->actingInSchool($this->admin, $this->school)->post('/school/logo', ['logo' => $this->picture(1000, 500)])->assertSessionHasNoErrors();
        $this->assertNotNull($this->school->refresh()->logo_path);

        $this->actingInSchool($this->studentUser, $this->school)->get('/school/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertSee('/school/logo', false);
    }
}
