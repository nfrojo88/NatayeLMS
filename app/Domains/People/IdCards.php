<?php

namespace App\Domains\People;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Models\School;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;

/**
 * Student ID cards (Decision #100). The QR code holds only the school code
 * and the admission number, so a lost card shows nothing more than what
 * is printed on it.
 */
class IdCards
{
    /**
     * @param  Collection<int, Student>  $students
     * @return Collection<int, array{student: Student, section: ?string, year: ?string, validUntil: ?string, qr: string, contact: ?Guardian}>
     */
    public function cards(School $school, Collection $students, bool $withContacts): Collection
    {
        $enrollments = Enrollment::whereIn('student_id', $students->pluck('id'))
            ->where('status', EnrollmentStatus::Active)
            ->with(['section.grade', 'academicYear'])
            ->get()
            ->keyBy('student_id');

        $contacts = $withContacts ? $this->contacts($students) : collect();

        return $students->map(function (Student $student) use ($school, $enrollments, $contacts) {
            $enrollment = $enrollments->get($student->id);

            return [
                'student' => $student,
                'section' => $enrollment?->section?->label(),
                'year' => $enrollment?->academicYear?->name,
                'validUntil' => $enrollment?->academicYear?->end_date?->format('M j, Y'),
                'qr' => self::qr(self::code($school, $student)),
                'contact' => $contacts->get($student->id),
            ];
        })->values();
    }

    public static function code(School $school, Student $student): string
    {
        return 'NATAYE:'.$school->code.':'.$student->admission_number;
    }

    public static function qr(string $text): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(96, 1), new SvgImageBackEnd)))->writeString($text);

        return trim(substr($svg, strpos($svg, "\n") + 1));
    }

    /**
     * The primary (or first verified) guardian with a phone, by student id.
     *
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Guardian>
     */
    private function contacts(Collection $students): Collection
    {
        return StudentGuardian::whereIn('student_id', $students->pluck('id'))
            ->whereNotNull('verified_at')
            ->with('guardian')
            ->get()
            ->filter(fn (StudentGuardian $l) => filled($l->guardian?->phone))
            ->sortByDesc(fn (StudentGuardian $l) => (int) $l->is_primary)
            ->groupBy('student_id')
            ->map(fn (Collection $links) => $links->first()->guardian);
    }
}
