<?php

namespace App\Domains\Academy;

use App\Domains\Academy\Models\AcademyCertificate;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Course certificates (Decision #117): issued once, the moment a student
 * has finished every lesson of a published course. Anyone can check one
 * by its code on a public page that shows only the first name and initial.
 */
class Certificates
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly Academy $academy) {}

    public function issueIfComplete(User $user, AcademyCourse $course, ?School $school): ?AcademyCertificate
    {
        if (! $course->is_published) {
            return null;
        }
        $progress = $this->academy->progress($course, $user);
        if ($progress['total'] === 0 || $progress['done'] < $progress['total']) {
            return null;
        }
        $existing = AcademyCertificate::where('user_id', $user->id)->where('academy_course_id', $course->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            $certificate = AcademyCertificate::create([
                'user_id' => $user->id, 'academy_course_id' => $course->id, 'code' => $this->newCode(),
                'student_name' => $user->name, 'course_title' => $course->title, 'lessons' => $progress['total'], 'issued_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Finished twice at the same moment: keep the first.
            return AcademyCertificate::where('user_id', $user->id)->where('academy_course_id', $course->id)->first();
        }

        if ($school !== null) {
            $user->notify(new SchoolNotification($school->id, $school->name, SchoolNotification::KIND_ACADEMY, 'Certificate earned',
                "Well done! You finished every lesson of {$course->title}. Your certificate is ready to print.", route('academy.certificates.show', $certificate)));
        }

        return $certificate;
    }

    public function find(string $code): ?AcademyCertificate
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
        $formatted = strlen($clean) === 10 && str_starts_with($clean, 'NC') ? 'NC-'.substr($clean, 2, 4).'-'.substr($clean, 6, 4) : $clean;

        return AcademyCertificate::where('code', $formatted)->first();
    }

    private function newCode(): string
    {
        do {
            $code = 'NC-'.$this->part().'-'.$this->part();
        } while (AcademyCertificate::where('code', $code)->exists());

        return $code;
    }

    private function part(): string
    {
        $out = '';
        for ($i = 0; $i < 4; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $out;
    }
}
