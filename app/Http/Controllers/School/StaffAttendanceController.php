<?php

namespace App\Http\Controllers\School;

use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\StaffAttendance\Models\StaffAttendanceRecord;
use App\Domains\StaffAttendance\StaffAttendance;
use App\Domains\StaffAttendance\StaffAttendanceStatus;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The daily staff attendance register and the monthly summary
 * (Decision #120).
 */
class StaffAttendanceController extends Controller
{
    public function __construct(
        private readonly StaffAttendance $attendance,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Request $request): View
    {
        $school = $this->currentSchool->require();
        $day = $this->day($request->query('date'));
        $rows = $this->attendance->day($day);

        return view('school.staff-attendance.index', [
            'day' => $day,
            'today' => $school->today(),
            'rows' => $rows,
            'closed' => SchoolEvent::noClassesOn($day),
            'counts' => $rows->map(fn ($r) => $r['record']?->status?->value ?? ($r['leave'] ? 'leave' : 'unmarked'))->countBy(),
            'selfCheckIn' => StaffAttendance::selfCheckIn($school),
            'startTime' => StaffAttendance::startTime($school),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'rows' => ['array'],
            'rows.*.status' => ['nullable', Rule::in(array_map(fn ($s) => $s->value, StaffAttendanceStatus::choosable()))],
            'rows.*.arrived_at' => ['nullable', 'date_format:H:i'],
            'rows.*.note' => ['nullable', 'string', 'max:200'],
        ]);
        $count = $this->attendance->save($this->parse($data['date']), $data['rows'] ?? []);

        return back()->with('status', trans_choice('{0} Nothing to save: choose a status for each person.|{1} Saved for :count person.|[2,*] Saved for :count people.', $count));
    }

    public function presentRest(Request $request): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $count = $this->attendance->markRestPresent($this->parse($data['date']));

        return back()->with('status', trans_choice('{0} Everyone is marked already.|{1} :count more person marked present.|[2,*] :count more people marked present.', $count));
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_check_in' => ['nullable', 'boolean'],
            'staff_start_time' => ['required', 'date_format:H:i'],
        ]);
        $school = $this->currentSchool->require();
        $school->update(['settings_json' => array_merge($school->settings_json ?? [], [
            'staff_check_in' => (bool) ($data['staff_check_in'] ?? false),
            'staff_start_time' => $data['staff_start_time'],
        ])]);

        return back()->with('status', __('Saved.'));
    }

    public function month(Request $request): View
    {
        $month = $this->month_($request->query('month'));

        return view($request->boolean('print') ? 'school.staff-attendance.month-print' : 'school.staff-attendance.month', [
            'month' => $month,
            'rows' => $this->attendance->month($month),
            'days' => count($this->attendance->schoolDays($month)),
        ]);
    }

    /**
     * A staff member's own record for a month, and check-in.
     */
    public function mine(Request $request): View
    {
        $membership = $this->currentSchool->membership();
        abort_unless($membership?->isStaff(), 403);
        $school = $this->currentSchool->require();
        $month = $this->month_($request->query('month'));

        return view('school.staff-attendance.mine', [
            'month' => $month,
            'records' => StaffAttendanceRecord::where('membership_id', $membership->id)
                ->whereDate('date', '>=', $month->startOfMonth())->whereDate('date', '<=', $month->endOfMonth())
                ->orderByDesc('date')->get(),
            'today' => StaffAttendanceRecord::where('membership_id', $membership->id)->whereDate('date', $school->today())->first(),
            'selfCheckIn' => StaffAttendance::selfCheckIn($school),
            'startTime' => StaffAttendance::startTime($school),
        ]);
    }

    public function checkIn(): RedirectResponse
    {
        abort_unless($this->currentSchool->membership()?->isStaff(), 403);
        $record = $this->attendance->checkIn($this->currentSchool->membership());

        return back()->with('status', $record->status === StaffAttendanceStatus::Late
            ? __('Checked in at :time (late).', ['time' => $record->arrived_at])
            : __('Checked in at :time.', ['time' => $record->arrived_at]));
    }

    public function checkOut(): RedirectResponse
    {
        abort_unless($this->currentSchool->membership()?->isStaff(), 403);
        $record = $this->attendance->checkOut($this->currentSchool->membership());

        return back()->with('status', __('Checked out at :time.', ['time' => $record?->left_at]));
    }

    private function parse(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->currentSchool->require()->tz());
    }

    private function day(mixed $value): CarbonImmutable
    {
        $today = $this->currentSchool->require()->today();
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return $today;
        }
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, $today->getTimezone());

        return $day === false || $day->gt($today) ? $today : $day;
    }

    private function month_(mixed $value): CarbonImmutable
    {
        $today = $this->currentSchool->require()->today();
        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $value, $today->getTimezone());
            if ($month !== false && $month->lte($today)) {
                return $month->startOfMonth();
            }
        }

        return $today->startOfMonth();
    }
}
