@php
    use App\Domains\Access\SystemRoles;
    use App\Http\Controllers\School\Classroom\ClassController;

    // Each group: a heading and its links [route, label, icon, active route patterns].
    $groups = [];

    if (isset($currentSchool)) {
        $overview = [['dashboard', __('Dashboard'), 'home', ['dashboard']]];
        if ($currentMembership->hasRole(SystemRoles::PARENT)) {
            $overview[] = ['family.index', __('My children'), 'heart', ['family.*']];
        }
        $groups[] = [__('Overview'), $overview];

        $learning = [
            ['academy.index', __('Nataye Academy'), 'trophy', ['academy.index', 'academy.courses.*', 'academy.lessons.*', 'academy.subscribe']],
            ['academy.practice.index', __('Exam practice'), 'check-badge', ['academy.practice.*', 'academy.attempts.*']],
            ['academy.progress', __('Academy progress'), 'chart', ['academy.progress', 'academy.mistakes', 'academy.certificates.*']],
        ];
        if ($currentMembership->hasRole(SystemRoles::STUDENT)) {
            $learning[] = ['learn.index', __('My learning'), 'book', ['learn.index', 'learn.courses.*', 'learn.lessons.*', 'learn.quizzes.*']];
            $learning[] = ['learn.assignments.index', __('My work'), 'pencil', ['learn.assignments.*']];
            $learning[] = ['learn.results', __('My results'), 'star', ['learn.results']];
            $learning[] = ['learn.progress', __('My progress'), 'chart', ['learn.progress']];
            $learning[] = ['learn.diary', __('Class diary'), 'document', ['learn.diary']];
            $learning[] = ['learn.behaviour', __('Notes from teachers'), 'chat', ['learn.behaviour']];
            $learning[] = ['learn.library', __('Library'), 'book', ['learn.library']];
            $learning[] = ['learn.clubs', __('Clubs'), 'user-group', ['learn.clubs*']];
        }
        if ($currentMembership->hasRole(SystemRoles::STUDENT) || Gate::allows('attendance.record')) {
            $learning[] = ['timetable.mine', __('My timetable'), 'clock', ['timetable.mine']];
        }
        if (\App\Domains\Academics\Models\Section::where('homeroom_membership_id', $currentMembership->id)->whereHas('academicYear', fn ($q) => $q->where('is_current', true))->exists()) {
            $learning[] = ['school.homeroom', __('My homeroom'), 'user-group', ['school.homeroom', 'school.report-comments.*']];
        }
        if (Gate::allows('attendance.record')) {
            $learning[] = ['school.meetings.index', __('Parent meetings'), 'calendar', ['school.meetings.*']];
        }
        if (Gate::any(ClassController::PERMISSIONS)) {
            $learning[] = ['school.classes.index', __('Classes'), 'rectangle-group', ['school.classes.*', 'school.assessments.*', 'school.assignments.*', 'school.submissions.*', 'school.timetable.*']];
        }
        if (Gate::any(['courses.manage', 'courses.manage_all'])) {
            $learning[] = ['school.courses.index', __('Courses'), 'squares', ['school.courses.*', 'school.modules.*', 'school.lessons.*', 'school.resources.*']];
        }
        if (Gate::any(\App\Http\Controllers\School\Assessment\QuestionBankController::PERMISSIONS)) {
            $learning[] = ['school.question-bank.index', __('Question bank'), 'question', ['school.question-bank.*']];
        }
        $learning[] = ['school.videos.index', __('Videos'), 'video', ['school.videos.*']];
        if (Gate::any(['attendance.view_all', 'attendance.approve'])) {
            $learning[] = ['school.attendance.index', __('Attendance'), 'check-badge', ['school.attendance.*', 'school.absence-notes.*']];
        }
        if (app(\App\Domains\Activities\Clubs::class)->available()) {
            $learning[] = ['school.clubs.index', __('Clubs'), 'user-group', ['school.clubs.*']];
        }
        if (Gate::allows('library.manage')) {
            $learning[] = ['school.library.index', __('Library'), 'book', ['school.library.*']];
        }
        if (Gate::allows('timetable.manage')) {
            $learning[] = ['school.cover.index', __('Cover lessons'), 'arrows', ['school.cover.*']];
        }
        $groups[] = [__('Teaching and learning'), $learning];

        $records = [];
        if (app(\App\Domains\Reporting\FollowUp::class)->available()) {
            $records[] = ['school.follow-up', __('Follow up'), 'heart', ['school.follow-up']];
        }
        if (Gate::allows('results.approve')) {
            $records[] = ['school.results.index', __('Results'), 'trophy', ['school.results.*']];
        }
        if (Gate::allows('report_cards.manage')) {
            $records[] = ['school.report-cards.index', __('Report cards'), 'document', ['school.report-cards.*', 'school.year-end.*']];
        }
        if (Gate::allows('grading.manage')) {
            $records[] = ['school.grading.index', __('Grading'), 'scale', ['school.grading.*']];
        }
        if (Gate::any(['reports.view', 'school.audit.view'])) {
            $records[] = ['school.reports.index', __('Reports'), 'chart', ['school.reports.*']];
        }
        $groups[] = [__('Records'), $records];

        $people = [];
        if (Gate::allows('students.view')) {
            $people[] = ['school.students.index', __('Students'), 'academic-cap', ['school.students.*']];
        }
        if (Gate::allows('students.manage')) {
            $people[] = ['school.applications.index', __('Applications'), 'document', ['school.applications.*']];
        }
        if (Gate::allows('guardians.manage')) {
            $people[] = ['school.guardians.index', __('Guardians'), 'user-group', ['school.guardians.*']];
        }
        if (Gate::allows('staff.view')) {
            $people[] = ['school.staff.index', __('Staff'), 'briefcase', ['school.staff.*', 'school.members.*']];
        }
        if (Gate::any(['students.manage', 'staff.invite'])) {
            $people[] = ['school.imports.index', __('Imports'), 'upload', ['school.imports.*']];
        }
        if ($currentMembership->isStaff()) {
            $people[] = ['school.leave.index', __('Leave'), 'calendar', ['school.leave.*']];
        }
        if (Gate::allows('staff_attendance.manage')) {
            $people[] = ['school.staff-attendance.index', __('Staff attendance'), 'check-badge', ['school.staff-attendance.index', 'school.staff-attendance.month']];
        } elseif ($currentMembership->isStaff()) {
            $people[] = ['school.staff-attendance.mine', __('My attendance'), 'check-badge', ['school.staff-attendance.mine']];
        }
        if (Gate::allows('visitors.manage')) {
            $people[] = ['school.visitors.index', __('Visitors'), 'user-group', ['school.visitors.*']];
        }
        if (Gate::allows('fees.manage')) {
            $people[] = ['school.fees.index', __('School fees'), 'banknotes', ['school.fees.*']];
        }
        if (Gate::allows('transport.manage')) {
            $people[] = ['school.transport.index', __('School buses'), 'truck', ['school.transport.*']];
        }
        $groups[] = [__('People'), $people];

        $school = [
            ['school.announcements.index', __('Announcements'), 'megaphone', ['school.announcements.*']],
            ['school.calendar.index', __('Calendar'), 'calendar', ['school.calendar.*']],
        ];
        if ($currentMembership->isStaff()) {
            $school[] = ['school.rooms.index', __('Room bookings'), 'building', ['school.rooms.*']];
        }
        if (app(\App\Domains\Communication\PermissionSlips::class)->available()) {
            $school[] = ['school.consent.index', __('Permission slips'), 'document', ['school.consent.*']];
        }
        if (Gate::allows('academics.view')) {
            array_unshift($school, ['school.academics.years.index', __('Academics'), 'building', ['school.academics.*', 'school.campuses.*']]);
        }
        if (\App\Domains\Reporting\DataChecks::available(auth()->user())) {
            $school[] = ['school.data-checks', __('Data checks'), 'check-badge', ['school.data-checks']];
        }
        if (Gate::allows('school.settings.manage')) {
            $school[] = ['school.settings.edit', __('Settings'), 'cog', ['school.settings.*']];
        }
        $groups[] = [__('School'), $school];
    }

    if (Gate::allows('platform.manage')) {
        $groups[] = [__('Platform'), [
            ['platform.schools.index', __('Schools'), 'globe', ['platform.schools.*']],
            ['platform.academy.overview', __('Academy overview'), 'chart', ['platform.academy.overview']],
            ['platform.academy.courses.index', __('Academy courses'), 'video', ['platform.academy.courses.*', 'platform.academy.lessons.*']],
            ['platform.academy.sets.index', __('Exam practice'), 'check-badge', ['platform.academy.sets.*', 'platform.academy.questions.*']],
            ['platform.academy.subscriptions.index', __('Subscriptions'), 'trophy', ['platform.academy.subscriptions.*', 'platform.academy.codes.*']],
        ]];
    }
@endphp
<nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="{{ __('Main') }}">
    @foreach ($groups as [$heading, $links])
        @continue(empty($links))
        <div>
            <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ $heading }}</p>
            <ul class="space-y-0.5">
                @foreach ($links as [$route, $label, $icon, $patterns])
                    <li>
                        <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                            <x-icon :name="$icon" />
                            <span class="truncate">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
