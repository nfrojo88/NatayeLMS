<?php

namespace App\Domains\People\Actions;

use App\Domains\Academics\Actions\EnrollStudent;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\Actions\GrantSchoolRole;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admission and enrollment workflow (Blueprint §5.4):
 * create the student, optionally enroll, link a guardian and invite the
 * student to their own account — all or nothing.
 */
class AdmitStudent
{
    public function __construct(
        private readonly ChangeStudentStatus $changeStatus,
        private readonly EnrollStudent $enrollStudent,
        private readonly LinkGuardian $linkGuardian,
        private readonly GrantSchoolRole $grantRole,
        private readonly CurrentSchool $currentSchool,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated student fields
     * @param  array<string, mixed>|null  $guardian  LinkGuardian data
     */
    public function handle(array $data, ?Section $section = null, ?array $guardian = null, ?string $studentEmail = null): Student
    {
        return DB::transaction(function () use ($data, $section, $guardian, $studentEmail) {
            if (Student::withTrashed()->where('admission_number', $data['admission_number'])->exists()) {
                throw ValidationException::withMessages(['admission_number' => __('This admission number is already used in this school.')]);
            }

            $student = Student::create([
                'admission_number' => $data['admission_number'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'admission_date' => $data['admission_date'] ?? now(),
                'status' => StudentStatus::Applicant,
            ]);

            $this->changeStatus->recordInitial($student, 'Admitted');

            if ($section !== null) {
                $this->enrollStudent->handle($student, $section);
            }

            if ($guardian !== null) {
                $this->linkGuardian->handle($student, $guardian);
            }

            if ($studentEmail !== null && $studentEmail !== '') {
                $user = $this->grantRole->handle($this->currentSchool->require(), $student->fullName(), $studentEmail, SystemRoles::STUDENT);
                $student->update(['user_id' => $user->id]);
            }

            return $student->refresh();
        });
    }
}
