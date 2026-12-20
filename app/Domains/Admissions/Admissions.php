<?php

namespace App\Domains\Admissions;

use App\Domains\Academics\Models\Section;
use App\Domains\Admissions\Models\AdmissionApplication;
use App\Domains\Admissions\Notifications\ApplicationUpdate;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\AdmitStudent;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Online admission applications (Decision #119): a family applies from the
 * school's public page, the office books an interview and decides, and an
 * accepted child is admitted as a student in one step.
 */
class Admissions
{
    /** Applications still being decided from one phone number. */
    public const MAX_OPEN_PER_PHONE = 5;

    /** Letters and digits that cannot be mistaken for each other. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly AdmitStudent $admitStudent,
    ) {}

    public static function isOpen(School $school): bool
    {
        return (bool) $school->setting('applications_open', false);
    }

    /**
     * The last nine digits, so +251 911 22 33 44 and 0911223344 match.
     */
    public static function phoneKey(string $phone): string
    {
        return substr(preg_replace('/\D/', '', $phone) ?? '', -9);
    }

    /**
     * @param  array<string, mixed>  $data  validated form fields
     */
    public function submit(School $school, array $data): AdmissionApplication
    {
        return $this->currentSchool->run($school, function () use ($school, $data) {
            $key = self::phoneKey($data['phone']);
            $open = AdmissionApplication::whereIn('status', [ApplicationStatus::Submitted, ApplicationStatus::Interview, ApplicationStatus::Waitlisted])
                ->get(['phone'])->filter(fn ($a) => self::phoneKey($a->phone) === $key)->count();
            if ($open >= self::MAX_OPEN_PER_PHONE) {
                throw ValidationException::withMessages(['phone' => __('This phone number already has :count applications waiting for an answer.', ['count' => $open])]);
            }

            $application = null;
            for ($try = 0; $try < 5 && $application === null; $try++) {
                try {
                    $application = AdmissionApplication::create($data + ['reference' => $this->newReference(), 'status' => ApplicationStatus::Submitted]);
                } catch (UniqueConstraintViolationException) {
                    // The reference was taken: draw another.
                }
            }
            $application ?? throw ValidationException::withMessages(['phone' => __('The application could not be saved. Please try again.')]);
            $application->load('grade');

            $staff = SchoolMembership::whereHas('roles.permissions', fn ($q) => $q->where('code', 'students.manage'))
                ->with('user')->get()->filter(fn (SchoolMembership $m) => $m->isActive() && $m->user !== null);
            Notification::send($staff->pluck('user'), new SchoolNotification(
                $school->id,
                $school->name,
                SchoolNotification::KIND_ADMISSIONS,
                'New application',
                "{$application->childName()} applied for {$application->grade->name}.",
                route('school.applications.show', $application),
            ));

            $this->tell($school, $application, 'Application received', [
                "Thank you. We have received the application for {$application->childName()} ({$application->grade->name}).",
                "Your reference is {$application->reference}. Keep it with the phone number you gave to check the application.",
            ]);

            return $application;
        });
    }

    public function find(School $school, string $reference, string $phone): ?AdmissionApplication
    {
        return $this->currentSchool->run($school, function () use ($reference, $phone) {
            $application = AdmissionApplication::where('reference', strtoupper(trim($reference)))->with('grade')->first();

            return $application !== null && self::phoneKey($application->phone) === self::phoneKey($phone) && self::phoneKey($phone) !== ''
                ? $application : null;
        });
    }

    public function interview(AdmissionApplication $application, CarbonImmutable $at, ?string $note): void
    {
        $this->checkOpen($application);
        $school = $this->currentSchool->require();
        $application->update(['status' => ApplicationStatus::Interview, 'interview_at' => $at, 'interview_note' => $note]);

        $this->tell($school, $application, 'Interview booked', array_values(array_filter([
            "Please come with {$application->child_first_name} on {$school->local($at, 'l, M j, Y \a\t H:i')}.",
            $note,
        ])));
    }

    public function decide(AdmissionApplication $application, ApplicationStatus $status, ?string $note): void
    {
        $this->checkOpen($application);
        if (! in_array($status, [ApplicationStatus::Accepted, ApplicationStatus::Waitlisted, ApplicationStatus::Declined], true)) {
            throw ValidationException::withMessages(['status' => __('Choose a decision.')]);
        }

        $application->update([
            'status' => $status,
            'decision_note' => $note,
            'decided_at' => now(),
            'decided_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        $line = match ($status) {
            ApplicationStatus::Accepted => "We are pleased to offer {$application->child_first_name} a place in {$application->grade->name}. Please contact the school office to complete the admission.",
            ApplicationStatus::Waitlisted => "{$application->child_first_name} is on our waiting list for {$application->grade->name}. We will tell you if a place becomes free.",
            default => "We are sorry: we cannot offer {$application->child_first_name} a place in {$application->grade->name} this time.",
        };
        $this->tell($this->currentSchool->require(), $application, 'Decision on your application', array_values(array_filter([$line, $note])));
    }

    /**
     * Admit an accepted child: create the student, enroll them if a section
     * is given, and link the parent from the application.
     */
    public function admit(AdmissionApplication $application, string $admissionNumber, ?Section $section): Student
    {
        if ($application->status !== ApplicationStatus::Accepted) {
            throw ValidationException::withMessages(['admission_number' => __('Offer the child a place first.')]);
        }
        if ($section !== null && $section->grade_id !== $application->grade_id) {
            throw ValidationException::withMessages(['section_id' => __('Choose a section of :grade.', ['grade' => $application->grade->name])]);
        }

        return DB::transaction(function () use ($application, $admissionNumber, $section) {
            $student = $this->admitStudent->handle([
                'admission_number' => trim($admissionNumber),
                'first_name' => $application->child_first_name,
                'middle_name' => $application->child_middle_name,
                'last_name' => $application->child_last_name,
                'date_of_birth' => $application->date_of_birth->toDateString(),
                'gender' => $application->gender,
            ], $section, [
                'full_name' => $application->guardian_name,
                'relationship' => $application->relationship,
                'phone' => $application->phone,
                'email' => $application->email,
                'is_primary' => true,
            ]);
            $application->update(['status' => ApplicationStatus::Admitted, 'student_id' => $student->id]);

            return $student;
        });
    }

    /**
     * Students already in the school with the same name and birthday: maybe
     * the same child applied twice, or came back.
     *
     * @return Collection<int, Student>
     */
    public function possibleMatches(AdmissionApplication $application): Collection
    {
        return Student::where('first_name', $application->child_first_name)
            ->where('last_name', $application->child_last_name)
            ->whereDate('date_of_birth', $application->date_of_birth)
            ->get();
    }

    private function checkOpen(AdmissionApplication $application): void
    {
        if (! $application->status->isOpen() && $application->status !== ApplicationStatus::Accepted) {
            throw ValidationException::withMessages(['status' => __('This application is closed.')]);
        }
        $application->loadMissing('grade');
    }

    /**
     * @param  list<string>  $lines
     */
    private function tell(School $school, AdmissionApplication $application, string $subject, array $lines): void
    {
        if (blank($application->email)) {
            return;
        }

        Notification::route('mail', $application->email)->notify(
            new ApplicationUpdate($school->name, $subject, $lines, route('admissions.status', $school->slug)),
        );
    }

    private function newReference(): string
    {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return 'A'.$code;
    }
}
