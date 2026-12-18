<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\TestSchedule;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Printable paper sheets for days without internet or power (Decision #87):
 * a blank monthly attendance register, a class list and a blank mark sheet.
 * They are web pages laid out for A4, printed or saved as PDF from the
 * browser, so Amharic text prints as it shows on screen.
 */
class PrintController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function register(Request $request, ClassOffering $offering): View
    {
        $this->authorize('viewAttendance', $offering);

        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $offering->load(['subject', 'section.grade', 'academicYear', 'teacher.user']);

        $month = isset($validated['month'])
            ? CarbonImmutable::createFromFormat('!Y-m', $validated['month'])
            : $this->currentSchool->require()->today()->startOfMonth();

        return view('school.print.register', [
            'offering' => $offering,
            'month' => $month,
            'days' => $this->classDays($offering, $month),
            'students' => $this->students(RecordAttendance::roster($offering)),
            'previous' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
        ]);
    }

    /**
     * A section's test and exam timetable (Decision #98), from today for 30
     * days unless dates are chosen.
     */
    public function tests(Request $request, Section $section, TestSchedule $schedule): View
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $school = $this->currentSchool->require();
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from']) : $school->today();
        $to = isset($data['to']) ? CarbonImmutable::parse($data['to']) : $from->addDays(30);
        abort_if($from->diffInDays($to) > 366, 422);

        return view('school.print.tests', [
            'section' => $section->load(['grade', 'academicYear']),
            'days' => $schedule->forSection($section, $school, $from, $to),
            'from' => $from,
            'to' => $to,
            'school' => $school,
        ]);
    }

    public function classList(Section $section): View
    {
        $section->load(['grade', 'academicYear']);
        $students = $this->students($section->activeEnrollments()->pluck('student_id'));
        $withContacts = Gate::allows('guardians.manage');

        return view('school.print.class-list', [
            'section' => $section,
            'students' => $students,
            'withContacts' => $withContacts,
            'contacts' => $withContacts ? $this->guardianContacts($students) : collect(),
            'teachers' => $section->offerings()->with(['subject', 'teacher.user'])->get()->sortBy('subject.name'),
        ]);
    }

    public function markSheet(Assessment $assessment): View
    {
        $offering = $assessment->offering;
        $this->authorize('manageAssessments', $offering);
        $offering->load(['subject', 'section.grade', 'teacher.user']);

        return view('school.print.mark-sheet', [
            'assessment' => $assessment->load('term'),
            'offering' => $offering,
            'students' => $this->students(RecordAttendance::roster($offering)),
        ]);
    }

    /**
     * Days of the month the class meets: its timetabled weekdays (Monday to
     * Friday when it has no timetable), inside the academic year, without
     * holidays and closures.
     *
     * @return Collection<int, CarbonImmutable>
     */
    private function classDays(ClassOffering $offering, CarbonImmutable $month): Collection
    {
        $weekdays = TimetableEntry::where('class_offering_id', $offering->id)->pluck('day_of_week')->unique();
        if ($weekdays->isEmpty()) {
            $weekdays = collect([1, 2, 3, 4, 5]);
        }

        $from = $month->startOfMonth();
        $to = $month->endOfMonth()->startOfDay();
        $yearStart = CarbonImmutable::parse($offering->academicYear->start_date);
        $yearEnd = CarbonImmutable::parse($offering->academicYear->end_date);
        $closed = SchoolEvent::whereIn('category', [EventCategory::Holiday->value, EventCategory::Closure->value])
            ->between($from, $to)->get();

        $days = collect();
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            if ($weekdays->contains($day->isoWeekday())
                && $day->betweenIncluded($yearStart, $yearEnd)
                && ! $closed->contains(fn (SchoolEvent $e) => $e->covers($day))) {
                $days->push($day);
            }
        }

        return $days;
    }

    /**
     * @param  Collection<int, int>  $ids
     * @return Collection<int, Student>
     */
    private function students(Collection $ids): Collection
    {
        return Student::whereIn('id', $ids)->orderBy('last_name')->orderBy('first_name')->get();
    }

    /**
     * The primary (or first verified) guardian of each student, by student id.
     *
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Guardian>
     */
    private function guardianContacts(Collection $students): Collection
    {
        return Student::whereIn('id', $students->pluck('id'))
            ->with(['guardianLinks' => fn ($q) => $q->whereNotNull('verified_at')->with('guardian')])
            ->get()
            ->mapWithKeys(function (Student $student) {
                $link = $student->guardianLinks->sortByDesc('is_primary')->first();

                return $link ? [$student->id => $link->guardian] : [];
            });
    }
}
