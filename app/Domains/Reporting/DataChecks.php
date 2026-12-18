<?php

namespace App\Domains\Reporting;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Gaps in the school's records that block day-to-day use (Decision #88):
 * each check counts the problem, lists the first few cases with a link to
 * fix them, and is shown only to staff who may fix it.
 */
class DataChecks
{
    public const SAMPLE = 10;

    /** Permission needed to see (and fix) each check. */
    public const PERMISSIONS = [
        'no_current_year' => 'academics.manage',
        'no_terms' => 'academics.manage',
        'students_without_section' => 'students.manage',
        'students_without_guardian' => 'guardians.manage',
        'links_waiting' => 'guardians.manage',
        'guardians_without_email' => 'guardians.manage',
        'classes_without_teacher' => 'academics.manage',
        'sections_without_homeroom' => 'academics.manage',
        'report_cards_without_comment' => 'report_cards.manage',
        'sections_without_timetable' => 'timetable.manage',
        'sections_over_capacity' => 'students.manage',
        'staff_not_signed_in' => 'staff.view',
    ];

    public static function available(User $user): bool
    {
        return Gate::forUser($user)->any(array_unique(array_values(self::PERMISSIONS)));
    }

    /**
     * @return list<array{key: string, title: string, help: string, count: int, items: Collection<int, array{label: string, url: ?string}>, more: ?string}>
     */
    public function run(User $user): array
    {
        $gate = Gate::forUser($user);
        $year = AcademicYear::where('is_current', true)->with('terms')->first();
        $checks = [];

        foreach (self::PERMISSIONS as $key => $permission) {
            if (! $gate->allows($permission)) {
                continue;
            }

            $check = $this->{lcfirst(str_replace('_', '', ucwords($key, '_')))}($year);
            if ($check !== null) {
                $checks[] = ['key' => $key] + $check;
            }
        }

        return $checks;
    }

    /**
     * @param  Collection<int, array{label: string, url: ?string}>  $items
     * @return array{title: string, help: string, count: int, items: Collection<int, array{label: string, url: ?string}>, more: ?string}
     */
    private function check(string $title, string $help, int $count, Collection $items, ?string $more = null): array
    {
        return ['title' => $title, 'help' => $help, 'count' => $count, 'items' => $items, 'more' => $more];
    }

    private function noCurrentYear(?AcademicYear $year): ?array
    {
        return $this->check(
            __('Current academic year'),
            __('Classes, attendance and timetables need a current academic year.'),
            $year === null ? 1 : 0,
            $year === null ? collect([['label' => __('No academic year is marked as current.'), 'url' => route('school.academics.years.index')]]) : collect(),
        );
    }

    private function noTerms(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $missing = $year->terms->isEmpty();

        return $this->check(
            __('Terms of the current year'),
            __('Exams, results and report cards belong to a term.'),
            $missing ? 1 : 0,
            $missing ? collect([['label' => __(':year has no terms.', ['year' => $year->name]), 'url' => route('school.academics.years.show', $year)]]) : collect(),
        );
    }

    private function studentsWithoutSection(?AcademicYear $year): array
    {
        $query = Student::where('status', StudentStatus::Active)
            ->whereDoesntHave('enrollments', fn (Builder $q) => $q
                ->where('status', EnrollmentStatus::Active)
                ->when($year, fn (Builder $q) => $q->where('academic_year_id', $year->id)));

        return $this->check(
            __('Active students without a section'),
            __('They have no classes, timetable or attendance until they are placed in a section of the current year.'),
            (clone $query)->count(),
            $this->students($query),
        );
    }

    private function studentsWithoutGuardian(?AcademicYear $year): array
    {
        $query = Student::where('status', StudentStatus::Active)
            ->whereDoesntHave('guardianLinks', fn (Builder $q) => $q->whereNotNull('verified_at'));

        return $this->check(
            __('Active students without a verified guardian'),
            __('Nobody can follow these students in the parent portal, and the school has no checked contact.'),
            (clone $query)->count(),
            $this->students($query),
        );
    }

    private function linksWaiting(?AcademicYear $year): array
    {
        $count = StudentGuardian::whereNull('verified_at')->count();

        return $this->check(
            __('Guardian links waiting for verification'),
            __('Guardians see nothing until a person at the school checks the relationship.'),
            $count,
            collect(),
            $count > 0 ? route('school.guardians.index', ['status' => 'waiting']) : null,
        );
    }

    private function guardiansWithoutEmail(?AcademicYear $year): array
    {
        $query = Guardian::whereNull('email')->whereNull('user_id')
            ->whereHas('studentLinks', fn (Builder $q) => $q->whereNotNull('verified_at'));
        $count = (clone $query)->count();

        return $this->check(
            __('Verified guardians without an email address'),
            __('They cannot be invited to the parent portal; add an email, or reach them by phone.'),
            $count,
            $query->orderBy('full_name')->limit(self::SAMPLE)->get()
                ->map(fn (Guardian $g) => ['label' => collect([$g->full_name, $g->phone])->filter()->implode(' · '), 'url' => route('school.guardians.show', $g)]),
            $count > self::SAMPLE ? route('school.guardians.index', ['status' => 'no_email']) : null,
        );
    }

    private function classesWithoutTeacher(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $query = ClassOffering::where('academic_year_id', $year->id)->whereNull('teacher_membership_id');

        return $this->check(
            __('Classes without a teacher'),
            __('Nobody can take attendance, post lessons or enter marks for them.'),
            (clone $query)->count(),
            $query->with(['subject', 'section.grade'])->limit(self::SAMPLE)->get()
                ->map(fn (ClassOffering $o) => ['label' => $o->label(), 'url' => route('school.academics.sections.show', $o->section_id)]),
        );
    }

    private function sectionsWithoutHomeroom(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $query = Section::where('academic_year_id', $year->id)->where('status', 'active')->whereNull('homeroom_membership_id');

        return $this->check(
            __('Sections without a homeroom teacher'),
            __('The homeroom teacher follows the whole section and is the first contact for its families.'),
            (clone $query)->count(),
            $query->with('grade')->limit(self::SAMPLE)->get()
                ->map(fn (Section $s) => ['label' => $s->label(), 'url' => route('school.academics.sections.show', $s)]),
        );
    }

    private function reportCardsWithoutComment(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $query = ReportCard::where('academic_year_id', $year->id)
            ->where('status', ReportCardStatus::Ready)
            ->whereNotExists(fn ($q) => $q->from('report_card_comments')
                ->whereColumn('report_card_comments.student_id', 'report_cards.student_id')
                ->whereColumn('report_card_comments.term_id', 'report_cards.term_id'));

        return $this->check(
            __('Report cards without a class teacher\'s comment'),
            __('Ready to publish but with no conduct grade or comment. Write them, then generate the cards again.'),
            (clone $query)->count(),
            $query->with(['student', 'term'])->limit(self::SAMPLE)->get()
                ->map(fn (ReportCard $c) => [
                    'label' => $c->student->fullName().' · '.$c->term->name,
                    'url' => $c->section_id === null ? null : route('school.report-comments.edit', [$c->section_id, 'term_id' => $c->term_id]),
                ]),
        );
    }

    private function sectionsWithoutTimetable(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $query = Section::where('academic_year_id', $year->id)
            ->whereHas('activeEnrollments')
            ->whereNotIn('id', TimetableEntry::where('academic_year_id', $year->id)->select('section_id'));

        return $this->check(
            __('Sections without a timetable'),
            __('Students and teachers see no periods, and missing registers cannot be found.'),
            (clone $query)->count(),
            $query->with('grade')->limit(self::SAMPLE)->get()
                ->map(fn (Section $s) => ['label' => $s->label(), 'url' => route('school.timetable.show', $s)]),
        );
    }

    private function sectionsOverCapacity(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $over = Section::where('academic_year_id', $year->id)->whereNotNull('capacity')
            ->withCount('activeEnrollments')->with('grade')->get()
            ->filter(fn (Section $s) => $s->active_enrollments_count > $s->capacity)
            ->values();

        return $this->check(
            __('Sections over capacity'),
            __('More students are enrolled than the section has places for.'),
            $over->count(),
            $over->take(self::SAMPLE)->map(fn (Section $s) => [
                'label' => __(':section: :count of :capacity places', ['section' => $s->label(), 'count' => $s->active_enrollments_count, 'capacity' => $s->capacity]),
                'url' => route('school.academics.sections.show', $s),
            ]),
        );
    }

    private function staffNotSignedIn(?AcademicYear $year): array
    {
        $query = SchoolMembership::where('membership_status', MembershipStatus::Invited)
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()));
        $count = (clone $query)->count();

        return $this->check(
            __('Staff invited but not signed in yet'),
            __('Send the invitation again from their account help if it was lost.'),
            $count,
            $query->with('user')->limit(self::SAMPLE)->get()
                ->map(fn (SchoolMembership $m) => ['label' => collect([$m->user->name, $m->user->email])->filter()->implode(' · '), 'url' => null]),
            $count > 0 ? route('school.staff.index') : null,
        );
    }

    /**
     * @param  Builder<Student>  $query
     * @return Collection<int, array{label: string, url: ?string}>
     */
    private function students(Builder $query): Collection
    {
        return $query->orderBy('last_name')->orderBy('first_name')->limit(self::SAMPLE)->get()
            ->map(fn (Student $s) => ['label' => $s->fullName().' · '.$s->admission_number, 'url' => route('school.students.show', $s)]);
    }
}
