<?php

namespace App\Http\Controllers;

use App\Domains\Academics\Agenda;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Academy\StudyPlan;
use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\TestSchedule;
use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Communication\Actions\AnnouncementAudienceResolver;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Meetings\Models\MeetingSlot;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Reporting\DataChecks;
use App\Domains\Reporting\FollowUp;
use App\Domains\StaffAttendance\Models\StaffAttendanceRecord;
use App\Domains\StaffAttendance\StaffAttendance;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Learn\LearnController;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(CurrentSchool $currentSchool, AnnouncementAudienceResolver $audience, GuardianAccess $guardianAccess, Agenda $agenda, StudyPlan $studyPlan): View
    {
        $school = $currentSchool->require();
        $membership = $currentSchool->membership();
        $currentYear = AcademicYear::where('is_current', true)->first();

        $setup = null;

        if (Gate::allows('school.settings.manage')) {
            // Real counts only: no placeholder figures (Blueprint §1.2).
            $setup = [
                'profile_complete' => filled($school->email) && filled($school->phone) && filled($school->city),
                'active_staff' => $this->staff()->where('membership_status', MembershipStatus::Active)->count(),
                'invited_staff' => $this->staff()->where('membership_status', MembershipStatus::Invited)->count(),
                'current_year' => $currentYear,
                'grades' => Grade::count(),
                'subjects' => Subject::count(),
                'sections' => Section::count(),
                'students' => Student::where('status', StudentStatus::Active)->count(),
            ];
        }

        $teaching = $this->teaching($currentSchool, $currentYear);

        return view('dashboard', [
            'school' => $school,
            // Self check-in for staff, when the school uses it (Decision #120).
            'staffCheckIn' => $membership->isStaff() && StaffAttendance::selfCheckIn($school) && $school->today()->isWeekday() && SchoolEvent::noClassesOn($school->today()) === null
                ? ['today' => StaffAttendanceRecord::where('membership_id', $membership->id)->whereDate('date', $school->today())->first()]
                : null,
            'academyPlan' => $membership->hasRole(SystemRoles::STUDENT) ? $studyPlan->summary(auth()->user(), $school) : null,
            'roles' => $membership->roles()->pluck('name'),
            'setup' => $setup,
            // Open data checks, for school admins (Decision #88).
            'openChecks' => $setup === null ? 0 : collect(app(DataChecks::class)->run(auth()->user()))->where('count', '>', 0)->count(),
            // Students to follow up, for staff who see that list (Decision #89).
            'followUp' => app(FollowUp::class)->available($membership) ? app(FollowUp::class)->count($membership) : 0,
            'teaching' => $teaching,
            'learning' => $this->learning($currentSchool),
            'children' => $guardianAccess->isParent() ? $guardianAccess->links($membership->user) : null,
            'awaitingApproval' => Gate::allows('attendance.approve')
                ? AttendanceSession::where('status', AttendanceSessionStatus::Submitted)->count()
                : null,
            'notesWaiting' => Gate::allows('attendance.approve')
                ? AbsenceNote::where('status', AbsenceNoteStatus::Pending)->count()
                : null,
            'announcements' => $audience->visibleTo(Announcement::live(), $membership)->latest('published_at')->limit(5)->get(),
            'agenda' => $this->studentAgenda($membership, $agenda, $school),
            'todo' => $teaching !== null ? $agenda->teacherTodo($school, $membership->id) : null,
            'teacherLive' => $teaching !== null ? $agenda->teacherLive($membership->id) : collect(),
            'meetings' => $this->meetings($membership, $guardianAccess),
            'upcoming' => SchoolEvent::visibleTo($membership)->between($school->today(), $school->today()->addDays(30))->limit(6)->get(),
        ]);
    }

    /**
     * Booked parent–teacher meetings in the next 14 days: a teacher's own,
     * or those of a parent's verified children (Decision #90).
     *
     * @return Collection<int, MeetingSlot>
     */
    private function meetings(SchoolMembership $membership, GuardianAccess $guardianAccess)
    {
        $childIds = $guardianAccess->isParent() ? $guardianAccess->links($membership->user)->pluck('student_id') : collect();

        return MeetingSlot::upcoming()
            ->whereNotNull('student_id')
            ->where('starts_at', '<', now()->addDays(14))
            ->where(fn ($q) => $q->where('teacher_membership_id', $membership->id)->orWhereIn('student_id', $childIds))
            ->with(['student', 'teacher.user'])
            ->orderBy('starts_at')
            ->limit(10)
            ->get();
    }

    /**
     * @return Builder<SchoolMembership>
     */
    private function staff(): Builder
    {
        return SchoolMembership::whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()));
    }

    /**
     * Today's periods for a teacher, with the attendance state of each class.
     *
     * @return array{today: CarbonImmutable, noClasses: ?SchoolEvent, periods: Collection<int, TimetableEntry>, sessions: Collection<int, AttendanceSession>}|null
     */
    private function teaching(CurrentSchool $currentSchool, ?AcademicYear $year): ?array
    {
        $membershipId = $currentSchool->membership()->id;

        // Only for members who teach classes this year.
        if ($year === null || Gate::denies('attendance.record')
            || ! ClassOffering::where('academic_year_id', $year->id)->where('teacher_membership_id', $membershipId)->exists()) {
            return null;
        }

        $today = $currentSchool->require()->today();
        $periods = TimetableEntry::where('academic_year_id', $year->id)
            ->where('teacher_membership_id', $membershipId)
            ->where('day_of_week', $today->isoWeekday())
            ->with(['offering.subject', 'offering.section.grade'])
            ->orderBy('starts_at')
            ->get();

        return [
            'today' => $today,
            'noClasses' => SchoolEvent::noClassesOn($today),
            'periods' => $periods,
            'sessions' => AttendanceSession::whereIn('class_offering_id', $periods->pluck('class_offering_id'))
                ->whereDate('attendance_date', $today)
                ->get()
                ->keyBy('class_offering_id'),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>|null
     */
    private function learning(CurrentSchool $currentSchool)
    {
        $membership = $currentSchool->membership();

        if (! $membership->hasRole(SystemRoles::STUDENT)) {
            return null;
        }

        $student = Student::where('user_id', $membership->user_id)->first();

        return $student === null ? collect() : LearnController::coursesWithProgress($student);
    }

    /**
     * Today's classes and work due soon, for a student (Decision #79).
     *
     * @return array{today: array<string, mixed>, due: Collection<int, array<string, mixed>>}|null
     */
    private function studentAgenda(SchoolMembership $membership, Agenda $agenda, School $school): ?array
    {
        if (! $membership->hasRole(SystemRoles::STUDENT)) {
            return null;
        }

        $student = Student::where('user_id', $membership->user_id)->first();

        return $student === null ? null : [
            'today' => $agenda->studentToday($school, $student),
            'due' => $agenda->studentDue($student),
            'live' => $agenda->studentLive($student),
            'tests' => app(TestSchedule::class)->forStudent($student, $school),
        ];
    }
}
