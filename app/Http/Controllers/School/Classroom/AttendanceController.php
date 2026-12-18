<?php

namespace App\Http\Controllers\School\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Attendance\Actions\ApproveAttendanceSession;
use App\Domains\Attendance\Actions\CorrectAttendanceRecord;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\People\Health;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * The marking sheet for a class on a date (today by default).
     */
    public function take(Request $request, ClassOffering $offering, CurrentSchool $currentSchool): View|RedirectResponse
    {
        $this->authorize('recordAttendance', $offering);

        $date = $this->date($request, $currentSchool);
        $session = $this->sessionFor($offering, $date);

        if ($session !== null && ! $session->isDraft()) {
            return redirect()->route('school.attendance.show', $session)
                ->with('status', __('Attendance for this date has been submitted.'));
        }

        $offering->load(['subject', 'section.grade', 'academicYear']);

        return view('school.attendance.take', [
            'offering' => $offering,
            'date' => $date,
            'today' => $currentSchool->require()->today(),
            'session' => $session,
            'noClasses' => $session === null ? SchoolEvent::noClassesOn($date) : null,
            'students' => Student::whereIn('id', RecordAttendance::roster($offering))
                ->orderBy('last_name')->orderBy('first_name')
                ->get(),
            'records' => $session?->records()->get()->keyBy('student_id') ?? collect(),
            'notes' => AbsenceNote::onDay(RecordAttendance::roster($offering), $date),
            // Allergies and conditions teachers should know about (Decision #103).
            'health' => app(Health::class)->alerts(RecordAttendance::roster($offering)),
        ]);
    }

    public function store(Request $request, ClassOffering $offering, RecordAttendance $recordAttendance): RedirectResponse
    {
        $this->authorize('recordAttendance', $offering);

        $data = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'marks' => ['required', 'array'],
            'marks.*.status' => ['nullable', Rule::enum(AttendanceStatus::class)],
            'marks.*.minutes_late' => ['nullable', 'integer', 'min:0', 'max:600'],
            'marks.*.remarks' => ['nullable', 'string', 'max:255'],
            'action' => ['required', Rule::in(['save', 'submit'])],
        ]);

        $submit = $data['action'] === 'submit';
        $session = $recordAttendance->handle($offering, CarbonImmutable::parse($data['attendance_date']), $data['marks'], $submit);

        if ($submit) {
            return redirect()->route('school.classes.show', $offering)->with('status', __('Attendance submitted.'));
        }

        return redirect()
            ->route('school.classes.attendance', [$offering, 'date' => $session->attendance_date->toDateString()])
            ->with('status', __('Draft saved. Submit it when the register is complete.'));
    }

    /**
     * School-wide list of attendance sessions, for approvers and viewers.
     */
    public function index(Request $request, CurrentSchool $currentSchool): View
    {
        abort_unless(Gate::any(['attendance.view_all', 'attendance.approve']), 403);

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::enum(AttendanceSessionStatus::class)],
        ]);

        $date = isset($filters['date']) ? CarbonImmutable::parse($filters['date']) : null;
        $status = $filters['status'] ?? null;

        return view('school.attendance.index', [
            'date' => $date,
            'status' => $status,
            'today' => $currentSchool->require()->today(),
            'awaitingApproval' => AttendanceSession::where('status', AttendanceSessionStatus::Submitted)->count(),
            'sessions' => AttendanceSession::query()
                ->when($date, fn (Builder $q) => $q->whereDate('attendance_date', $date))
                ->when($status, fn (Builder $q) => $q->where('status', $status))
                ->with(['offering.subject', 'offering.section.grade', 'recordedBy.user'])
                ->withCount([
                    'records',
                    'records as absent_count' => fn (Builder $q) => $q->where('status', AttendanceStatus::Absent),
                    'records as late_count' => fn (Builder $q) => $q->where('status', AttendanceStatus::Late),
                ])
                ->latest('attendance_date')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function show(AttendanceSession $session): View
    {
        $session->load(['offering.subject', 'offering.section.grade', 'recordedBy.user', 'approvedBy.user']);
        $this->authorize('viewAttendance', $session->offering);

        $records = $session->records()
            ->with(['student', 'changeLogs.changedBy'])
            ->get()
            ->sortBy(fn (AttendanceRecord $r) => [$r->student->last_name, $r->student->first_name])
            ->values();

        return view('school.attendance.show', [
            'session' => $session,
            'records' => $records,
            // Allergies and conditions teachers should know about (Decision #103).
            'health' => app(Health::class)->alerts($records->pluck('student_id')),
        ]);
    }

    public function approve(AttendanceSession $session, ApproveAttendanceSession $approve): RedirectResponse
    {
        $approve->handle($session);

        return back()->with('status', __('Attendance approved.'));
    }

    public function correct(Request $request, AttendanceRecord $record, CorrectAttendanceRecord $correct): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'minutes_late' => ['nullable', 'integer', 'min:0', 'max:600'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $correct->handle(
            $record,
            AttendanceStatus::from($data['status']),
            $data['reason'],
            isset($data['minutes_late']) ? (int) $data['minutes_late'] : null,
            $data['remarks'] ?? null,
        );

        return back()->with('status', __('Attendance for :record corrected.', ['record' => $record->student->fullName()]));
    }

    private function date(Request $request, CurrentSchool $currentSchool): CarbonImmutable
    {
        $value = $request->query('date');

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false) {
            return CarbonImmutable::parse($value);
        }

        return $currentSchool->require()->today();
    }

    private function sessionFor(ClassOffering $offering, CarbonImmutable $date): ?AttendanceSession
    {
        return AttendanceSession::where('class_offering_id', $offering->id)
            ->whereDate('attendance_date', $date)
            ->where('session_label', '')
            ->first();
    }
}
