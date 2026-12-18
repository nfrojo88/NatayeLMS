<?php

namespace App\Http\Controllers\School;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\Cover;
use App\Domains\Timetable\Enums\StaffAbsenceReason;
use App\Domains\Timetable\Models\StaffAbsence;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Academics\SectionController;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Teacher absences and cover lessons (Decision #102), for staff who manage
 * the timetable.
 */
class CoverController extends Controller
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly Cover $cover,
    ) {}

    public function index(): View
    {
        $today = $this->currentSchool->require()->today();
        $absences = StaffAbsence::whereDate('ends_on', '>=', $today->subDays(14)->toDateString())
            ->with('membership.user')
            ->orderBy('starts_on')
            ->get();

        return view('school.cover.index', [
            'today' => $today,
            'current' => $absences->filter(fn (StaffAbsence $a) => $a->ends_on->toDateString() >= $today->toDateString())->values(),
            'past' => $absences->filter(fn (StaffAbsence $a) => $a->ends_on->toDateString() < $today->toDateString())->sortByDesc('starts_on')->values(),
            'periods' => $absences->mapWithKeys(fn (StaffAbsence $a) => [$a->id => $this->cover->missedPeriods($a)]),
            'teachers' => SectionController::teacherOptions(),
            'reasons' => StaffAbsenceReason::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $today = $this->currentSchool->require()->today();
        $data = $request->validate([
            'membership_id' => ['required', 'integer', Rule::in(SectionController::teacherOptions()->pluck('id')->all())],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today->subDays(7)->toDateString()],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['required', Rule::enum(StaffAbsenceReason::class)],
            'note' => ['nullable', 'string', 'max:300'],
        ], [], ['membership_id' => __('teacher'), 'starts_on' => __('first day'), 'ends_on' => __('last day')]);

        if (CarbonImmutable::parse($data['starts_on'])->diffInDays(CarbonImmutable::parse($data['ends_on'])) >= StaffAbsence::MAX_DAYS) {
            throw ValidationException::withMessages(['ends_on' => __('An absence can be at most :days days. Record a longer one in parts.', ['days' => StaffAbsence::MAX_DAYS])]);
        }

        $overlaps = StaffAbsence::where('membership_id', $data['membership_id'])
            ->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists();
        if ($overlaps) {
            throw ValidationException::withMessages(['starts_on' => __('This teacher already has an absence on some of these days.')]);
        }

        $absence = StaffAbsence::create($data + ['recorded_by_membership_id' => $this->currentSchool->membership()->id]);

        return redirect()->route('school.cover.show', $absence)->with('status', __('Absence recorded. Choose who covers each period.'));
    }

    public function show(StaffAbsence $absence): View
    {
        $absence->load('membership.user', 'recordedBy.user');
        $periods = $this->cover->missedPeriods($absence);

        return view('school.cover.show', [
            'absence' => $absence,
            'periods' => $periods,
            'free' => $periods->mapWithKeys(fn (array $p) => [$p['key'] => $this->cover->freeTeachers($p['date'], $p['entry'])]),
            'today' => $this->currentSchool->require()->today(),
        ]);
    }

    public function update(Request $request, StaffAbsence $absence): RedirectResponse
    {
        $data = $request->validate(['cover' => ['array'], 'cover.*' => ['nullable', 'integer']]);

        $changed = $this->cover->assign($absence, $data['cover'] ?? []);

        return redirect()->route('school.cover.show', $absence)->with('status', trans_choice('{0} Nothing changed.|{1} :count cover saved. The teacher has been told.|[2,*] :count covers saved. The teachers have been told.', $changed));
    }

    public function destroy(StaffAbsence $absence): RedirectResponse
    {
        $absence->delete();

        return redirect()->route('school.cover.index')->with('status', __('Absence and its cover removed.'));
    }

    public function sheet(Request $request): View
    {
        $school = $this->currentSchool->require();
        $date = $request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date'))
            ? CarbonImmutable::parse((string) $request->query('date'))
            : $school->today();

        return view('school.print.cover-sheet', [
            'date' => $date,
            'rows' => $this->cover->sheet($date),
        ]);
    }
}
