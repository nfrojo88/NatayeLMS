<?php

use App\Http\Controllers\AcademyCertificateController;
use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AcademyPracticeController;
use App\Http\Controllers\AcademyProgressController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ApplyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Family\AbsenceNoteController as FamilyAbsenceNoteController;
use App\Http\Controllers\Family\BehaviourController as FamilyBehaviourController;
use App\Http\Controllers\Family\ClubController as FamilyClubController;
use App\Http\Controllers\Family\ConsentController as FamilyConsentController;
use App\Http\Controllers\Family\DiaryController as FamilyDiaryController;
use App\Http\Controllers\Family\FamilyController;
use App\Http\Controllers\Family\FeeController as FamilyFeeController;
use App\Http\Controllers\Family\HealthController as FamilyHealthController;
use App\Http\Controllers\Family\LibraryController as FamilyLibraryController;
use App\Http\Controllers\Family\MeetingController as FamilyMeetingController;
use App\Http\Controllers\Family\PickupController as FamilyPickupController;
use App\Http\Controllers\Family\ProgressController as FamilyProgressController;
use App\Http\Controllers\Family\TransportController as FamilyTransportController;
use App\Http\Controllers\Family\WeekController as FamilyWeekController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Learn\BehaviourController as LearnBehaviourController;
use App\Http\Controllers\Learn\ClubController as LearnClubController;
use App\Http\Controllers\Learn\DiaryController as LearnDiaryController;
use App\Http\Controllers\Learn\LearnController;
use App\Http\Controllers\Learn\LibraryController as LearnLibraryController;
use App\Http\Controllers\Learn\ProgressController as LearnProgressController;
use App\Http\Controllers\Learn\WorkController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Platform\AcademyCourseController;
use App\Http\Controllers\Platform\AcademyOverviewController;
use App\Http\Controllers\Platform\AcademyQuestionSetController;
use App\Http\Controllers\Platform\AcademySubscriptionController;
use App\Http\Controllers\Platform\SchoolController;
use App\Http\Controllers\School\AbsenceNoteController;
use App\Http\Controllers\School\Academics\AcademicYearController;
use App\Http\Controllers\School\Academics\OfferingController;
use App\Http\Controllers\School\Academics\SectionController;
use App\Http\Controllers\School\Academics\StructureController;
use App\Http\Controllers\School\Academics\SubjectController;
use App\Http\Controllers\School\AccountHelpController;
use App\Http\Controllers\School\AnnouncementController;
use App\Http\Controllers\School\ApplicationController;
use App\Http\Controllers\School\Assessment\AssessmentController;
use App\Http\Controllers\School\Assessment\AssignmentController;
use App\Http\Controllers\School\Assessment\GradingScaleController;
use App\Http\Controllers\School\Assessment\QuestionBankController;
use App\Http\Controllers\School\Assessment\ReportCardCommentController;
use App\Http\Controllers\School\Assessment\ReportCardController;
use App\Http\Controllers\School\Assessment\ResultController;
use App\Http\Controllers\School\Assessment\YearEndController;
use App\Http\Controllers\School\CalendarController;
use App\Http\Controllers\School\CampusController;
use App\Http\Controllers\School\Classroom\AttendanceController;
use App\Http\Controllers\School\Classroom\BehaviourController as ClassBehaviourController;
use App\Http\Controllers\School\Classroom\ClassController;
use App\Http\Controllers\School\Classroom\ClassProgressController;
use App\Http\Controllers\School\Classroom\DiaryController;
use App\Http\Controllers\School\ClubController;
use App\Http\Controllers\School\ConsentController;
use App\Http\Controllers\School\CoverController;
use App\Http\Controllers\School\DataChecksController;
use App\Http\Controllers\School\FeeController;
use App\Http\Controllers\School\FollowUpController;
use App\Http\Controllers\School\HomeroomController;
use App\Http\Controllers\School\ImportController;
use App\Http\Controllers\School\Learning\CourseController;
use App\Http\Controllers\School\Learning\LessonController;
use App\Http\Controllers\School\Learning\LiveLessonController;
use App\Http\Controllers\School\Learning\ResourceController;
use App\Http\Controllers\School\LeaveController;
use App\Http\Controllers\School\Library\LibraryController;
use App\Http\Controllers\School\MeetingController;
use App\Http\Controllers\School\PictureController;
use App\Http\Controllers\School\PrintController;
use App\Http\Controllers\School\ReportController;
use App\Http\Controllers\School\RoomController;
use App\Http\Controllers\School\SearchController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\School\StaffAttendanceController;
use App\Http\Controllers\School\StaffController;
use App\Http\Controllers\School\Students\BehaviourController as StudentBehaviourController;
use App\Http\Controllers\School\Students\EnrollmentController;
use App\Http\Controllers\School\Students\GuardianController;
use App\Http\Controllers\School\Students\GuardianLinkController;
use App\Http\Controllers\School\Students\HealthController as StudentHealthController;
use App\Http\Controllers\School\Students\IdCardController;
use App\Http\Controllers\School\Students\PickupController as StaffPickupController;
use App\Http\Controllers\School\Students\PromotionController;
use App\Http\Controllers\School\Students\StudentController;
use App\Http\Controllers\School\Students\StudentProgressController;
use App\Http\Controllers\School\Students\TranscriptController;
use App\Http\Controllers\School\TimetableController;
use App\Http\Controllers\School\TransportController;
use App\Http\Controllers\School\VideoController;
use App\Http\Controllers\School\VisitorController;
use App\Http\Controllers\SchoolSelectionController;
use App\Http\Controllers\TimetableViewController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::post('/locale', [LocaleController::class, 'update'])->middleware('throttle:30,1')->name('locale.update');

// Anyone can check a Nataye Academy certificate by its code (Phase 50).
Route::get('/certificate-check', [AcademyCertificateController::class, 'check'])->middleware('throttle:30,1')->name('certificates.check');

// A school's public admission page (Phase 52).
Route::get('/apply/{school:slug}', [ApplyController::class, 'show'])->name('admissions.apply');
Route::post('/apply/{school:slug}', [ApplyController::class, 'store'])->middleware('throttle:applications')->name('admissions.submit');
Route::get('/apply/{school:slug}/status', [ApplyController::class, 'status'])->name('admissions.status');
Route::post('/apply/{school:slug}/status', [ApplyController::class, 'check'])->middleware('throttle:application-checks')->name('admissions.check');

// Invitation links (signed, valid for a limited time).
Route::middleware(['guest', 'signed', 'throttle:10,1'])->group(function () {
    Route::get('/invitations/{user}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{user}', [InvitationController::class, 'store'])->name('invitations.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    // The user's own account (Phase 9). Not tied to a school.
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    // Fortify's two-step routes are POST only; confirm the password here first so it can return to a page.
    Route::get('/account/confirm', fn () => redirect()->route('account.show'))->middleware('password.confirm')->name('account.confirm');
    Route::post('/account/logout-other-devices', [AccountController::class, 'logoutOtherDevices'])->middleware('throttle:6,1')->name('account.logout-other-devices');
    Route::delete('/account/tokens/{token}', [AccountController::class, 'destroyToken'])->whereNumber('token')->name('account.tokens.destroy');

    Route::get('/schools/select', [SchoolSelectionController::class, 'index'])->name('schools.select');
    Route::post('/schools/select', [SchoolSelectionController::class, 'store'])->name('schools.select.store');

    // Platform Super Admin: works across schools.
    Route::middleware('can:platform.manage')->prefix('platform')->name('platform.')->group(function () {
        Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
        Route::get('/schools/create', [SchoolController::class, 'create'])->name('schools.create');
        Route::post('/schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::get('/schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
        Route::patch('/schools/{school}/status', [SchoolController::class, 'updateStatus'])->name('schools.status');

        // Nataye Academy content and subscriptions (Phase 45).
        Route::prefix('academy')->name('academy.')->group(function () {
            Route::get('/', [AcademyOverviewController::class, 'index'])->name('overview');
            Route::put('/exam-dates', [AcademyOverviewController::class, 'examDates'])->name('exam-dates.update');
            Route::get('/courses', [AcademyCourseController::class, 'index'])->name('courses.index');
            Route::post('/courses', [AcademyCourseController::class, 'store'])->name('courses.store');
            Route::get('/courses/{course}', [AcademyCourseController::class, 'show'])->name('courses.show');
            Route::put('/courses/{course}', [AcademyCourseController::class, 'update'])->name('courses.update');
            Route::delete('/courses/{course}', [AcademyCourseController::class, 'destroy'])->name('courses.destroy');
            Route::post('/courses/{course}/lessons', [AcademyCourseController::class, 'storeLesson'])->name('lessons.store');
            Route::get('/lessons/{lesson}', [AcademyCourseController::class, 'editLesson'])->name('lessons.edit');
            Route::put('/lessons/{lesson}', [AcademyCourseController::class, 'updateLesson'])->name('lessons.update');
            Route::delete('/lessons/{lesson}', [AcademyCourseController::class, 'destroyLesson'])->name('lessons.destroy');
            Route::get('/lessons/{lesson}/stream', [AcademyCourseController::class, 'stream'])->middleware('signed')->name('lessons.stream');

            Route::get('/subscriptions', [AcademySubscriptionController::class, 'index'])->name('subscriptions.index');
            Route::post('/plans', [AcademySubscriptionController::class, 'storePlan'])->name('plans.store');
            Route::put('/plans/{plan}', [AcademySubscriptionController::class, 'updatePlan'])->name('plans.update');
            Route::post('/subscriptions', [AcademySubscriptionController::class, 'storeSubscription'])->name('subscriptions.store');
            Route::post('/subscriptions/{subscription}/cancel', [AcademySubscriptionController::class, 'cancelSubscription'])->name('subscriptions.cancel');
            Route::post('/requests/{subscriptionRequest}/activate', [AcademySubscriptionController::class, 'activate'])->name('requests.activate');
            Route::post('/requests/{subscriptionRequest}/decline', [AcademySubscriptionController::class, 'decline'])->name('requests.decline');
            Route::get('/codes', [AcademySubscriptionController::class, 'codes'])->name('codes.index');
            Route::post('/codes', [AcademySubscriptionController::class, 'generate'])->name('codes.store');
            Route::get('/codes/print', [AcademySubscriptionController::class, 'printCodes'])->name('codes.print');

            // Exam practice: question sets, mock exams and past papers (Phase 46).
            Route::get('/practice', [AcademyQuestionSetController::class, 'index'])->name('sets.index');
            Route::post('/practice', [AcademyQuestionSetController::class, 'store'])->name('sets.store');
            Route::get('/practice/{set}', [AcademyQuestionSetController::class, 'show'])->name('sets.show');
            Route::put('/practice/{set}', [AcademyQuestionSetController::class, 'update'])->name('sets.update');
            Route::delete('/practice/{set}', [AcademyQuestionSetController::class, 'destroy'])->name('sets.destroy');
            Route::post('/practice/{set}/questions', [AcademyQuestionSetController::class, 'storeQuestion'])->name('questions.store');
            Route::post('/practice/{set}/import', [AcademyQuestionSetController::class, 'import'])->name('questions.import');
            Route::get('/questions/{question}', [AcademyQuestionSetController::class, 'editQuestion'])->name('questions.edit');
            Route::put('/questions/{question}', [AcademyQuestionSetController::class, 'updateQuestion'])->name('questions.update');
            Route::delete('/questions/{question}', [AcademyQuestionSetController::class, 'destroyQuestion'])->name('questions.destroy');
        });
    });

    // Everything below runs inside the current school.
    Route::middleware('school')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/school/logo', [PictureController::class, 'logo'])->name('school.logo');

        // Gaps in the school's records (Phase 21).
        Route::get('/data-checks', DataChecksController::class)->name('school.data-checks');
        Route::get('/follow-up', FollowUpController::class)->name('school.follow-up');
        Route::get('/homeroom', HomeroomController::class)->name('school.homeroom');
        Route::get('/sections/{section}/report-comments', [ReportCardCommentController::class, 'edit'])->name('school.report-comments.edit');
        Route::put('/sections/{section}/report-comments', [ReportCardCommentController::class, 'update'])->name('school.report-comments.update');

        // Parent–teacher meeting times (Phase 23).
        Route::prefix('meetings')->name('school.meetings.')->middleware('can:attendance.record')->group(function () {
            Route::get('/', [MeetingController::class, 'index'])->name('index');
            Route::post('/', [MeetingController::class, 'store'])->name('store');
            Route::post('/{slot}/withdraw', [MeetingController::class, 'withdraw'])->name('withdraw');
        });

        // Quick search across the school (Phase 17).
        Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');

        Route::middleware('can:school.settings.manage')->group(function () {
            Route::get('/school/settings', [SettingsController::class, 'edit'])->name('school.settings.edit');
            Route::put('/school/settings', [SettingsController::class, 'update'])->name('school.settings.update');
            Route::post('/school/logo', [PictureController::class, 'storeLogo'])->name('school.logo.store');
            Route::get('/school/campuses', [CampusController::class, 'index'])->name('school.campuses.index');
            Route::post('/school/campuses', [CampusController::class, 'store'])->name('school.campuses.store');
            Route::put('/school/campuses/{campus}', [CampusController::class, 'update'])->name('school.campuses.update');
            Route::delete('/school/campuses/{campus}', [CampusController::class, 'destroy'])->name('school.campuses.destroy');
            Route::delete('/school/logo', [PictureController::class, 'destroyLogo'])->name('school.logo.destroy');
        });

        Route::prefix('staff')->name('school.staff.')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('index');
            Route::get('/invite', [StaffController::class, 'create'])->name('create');
            Route::post('/', [StaffController::class, 'store'])->name('store');
            Route::get('/{membership}/edit', [StaffController::class, 'edit'])->name('edit');
            Route::put('/{membership}', [StaffController::class, 'update'])->name('update');
            Route::post('/{membership}/suspend', [StaffController::class, 'suspend'])->name('suspend');
            Route::post('/{membership}/reactivate', [StaffController::class, 'reactivate'])->name('reactivate');
            Route::put('/{membership}/profile', [StaffController::class, 'updateProfile'])->name('profile');
        });

        // Academic structure (Phase 2).
        Route::prefix('academics')->name('school.academics.')->group(function () {
            Route::middleware('can:academics.view')->group(function () {
                Route::get('/years', [AcademicYearController::class, 'index'])->name('years.index');
                Route::get('/years/{year}', [AcademicYearController::class, 'show'])->name('years.show');
                Route::get('/structure', [StructureController::class, 'index'])->name('structure');
                Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
                Route::get('/sections/{section}', [SectionController::class, 'show'])->name('sections.show');
                Route::get('/sections/{section}/print', [PrintController::class, 'classList'])->name('sections.print');
                Route::get('/sections/{section}/tests', [PrintController::class, 'tests'])->name('sections.tests');
            });

            Route::middleware('can:academics.manage')->group(function () {
                Route::post('/years', [AcademicYearController::class, 'store'])->name('years.store');
                Route::post('/years/{year}/current', [AcademicYearController::class, 'makeCurrent'])->name('years.current');
                Route::patch('/years/{year}/status', [AcademicYearController::class, 'updateStatus'])->name('years.status');
                Route::post('/years/{year}/terms', [AcademicYearController::class, 'storeTerm'])->name('terms.store');
                Route::delete('/years/{year}/terms/{term}', [AcademicYearController::class, 'destroyTerm'])->name('terms.destroy');
                Route::post('/structure/template', [StructureController::class, 'applyTemplate'])->name('structure.template');
                Route::post('/structure/levels', [StructureController::class, 'storeLevel'])->name('levels.store');
                Route::post('/structure/grades', [StructureController::class, 'storeGrade'])->name('grades.store');
                Route::put('/structure/grades/{grade}', [StructureController::class, 'updateGrade'])->name('grades.update');
                Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
                Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
                Route::post('/sections', [SectionController::class, 'store'])->name('sections.store');
                Route::put('/sections/{section}/homeroom', [SectionController::class, 'updateHomeroom'])->name('sections.homeroom');
                Route::post('/sections/{section}/offerings', [OfferingController::class, 'store'])->name('offerings.store');
                Route::put('/offerings/{offering}/teacher', [OfferingController::class, 'updateTeacher'])->name('offerings.teacher');
                Route::delete('/offerings/{offering}', [OfferingController::class, 'destroy'])->name('offerings.destroy');
            });
        });

        // Timetables (Phase 2).
        Route::get('/timetable/sections/{section}', [TimetableController::class, 'show'])
            ->middleware('can:timetable.view')->name('school.timetable.show');
        // Permission slips (Phase 37): checked in the controller.
        Route::prefix('permission-slips')->name('school.consent.')->group(function () {
            Route::get('/', [ConsentController::class, 'index'])->name('index');
            Route::post('/', [ConsentController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::get('/{consent}', [ConsentController::class, 'show'])->name('show');
            Route::get('/{consent}/print', [ConsentController::class, 'print'])->name('print');
            Route::post('/{consent}/remind', [ConsentController::class, 'remind'])->name('remind');
            Route::post('/{consent}/close', [ConsentController::class, 'close'])->name('close');
        });

        // Clubs and activities (Phase 40): checked in the controller.
        Route::prefix('clubs')->name('school.clubs.')->group(function () {
            Route::get('/', [ClubController::class, 'index'])->name('index');
            Route::post('/', [ClubController::class, 'store'])->name('store');
            Route::get('/{club}', [ClubController::class, 'show'])->name('show');
            Route::put('/{club}', [ClubController::class, 'update'])->name('update');
            Route::post('/{club}/close', [ClubController::class, 'close'])->name('close');
            Route::get('/{club}/print', [ClubController::class, 'print'])->name('print');
            Route::post('/{club}/members', [ClubController::class, 'addMember'])->name('members.store');
            Route::delete('/{club}/members/{member}', [ClubController::class, 'removeMember'])->name('members.destroy');
            Route::post('/{club}/notices', [ClubController::class, 'notice'])->middleware('throttle:10,1')->name('notices.store');
        });

        // Staff leave requests (Phase 42): checked in the controller.
        Route::prefix('leave')->name('school.leave.')->group(function () {
            Route::get('/', [LeaveController::class, 'index'])->name('index');
            Route::post('/', [LeaveController::class, 'store'])->middleware('throttle:10,1')->name('store');
            Route::get('/requests', [LeaveController::class, 'requests'])->name('requests');
            Route::post('/{leave}/withdraw', [LeaveController::class, 'withdraw'])->name('withdraw');
            Route::post('/{leave}/approve', [LeaveController::class, 'approve'])->name('approve');
            Route::post('/{leave}/decline', [LeaveController::class, 'decline'])->name('decline');
        });

        // Nataye Academy for students, families and staff (Phase 45).
        Route::prefix('academy')->name('academy.')->group(function () {
            Route::get('/', [AcademyController::class, 'index'])->name('index');
            Route::get('/subscribe', [AcademyController::class, 'subscribe'])->name('subscribe');
            Route::post('/plan', [AcademyController::class, 'savePlan'])->name('plan.save');
            Route::post('/redeem', [AcademyController::class, 'redeem'])->middleware('throttle:10,1')->name('redeem');
            Route::post('/requests', [AcademyController::class, 'request'])->middleware('throttle:5,1')->name('requests.store');
            Route::get('/courses/{course}', [AcademyController::class, 'course'])->name('courses.show');
            Route::get('/lessons/{lesson}', [AcademyController::class, 'lesson'])->name('lessons.show');
            Route::post('/lessons/{lesson}/done', [AcademyController::class, 'done'])->name('lessons.done');
            Route::get('/lessons/{lesson}/stream', [AcademyController::class, 'stream'])->middleware('signed')->name('lessons.stream');

            // Exam practice (Phase 46).
            Route::get('/practice', [AcademyPracticeController::class, 'index'])->name('practice.index');
            Route::get('/practice/{set}', [AcademyPracticeController::class, 'show'])->name('practice.show');
            Route::post('/practice/{set}/start', [AcademyPracticeController::class, 'start'])->name('practice.start');
            Route::get('/attempts/{attempt}', [AcademyPracticeController::class, 'attempt'])->name('attempts.show');
            Route::post('/attempts/{attempt}/answer', [AcademyPracticeController::class, 'answer'])->middleware('throttle:120,1')->name('attempts.answer');
            Route::post('/attempts/{attempt}/submit', [AcademyPracticeController::class, 'submit'])->name('attempts.submit');
            Route::get('/attempts/{attempt}/result', [AcademyPracticeController::class, 'result'])->name('attempts.result');

            // Certificates (Phase 50).
            Route::get('/certificates', [AcademyCertificateController::class, 'index'])->name('certificates.index');
            Route::get('/certificates/{certificate}', [AcademyCertificateController::class, 'show'])->name('certificates.show');

            // Progress and mistakes (Phase 47).
            Route::get('/progress', [AcademyProgressController::class, 'index'])->name('progress');
            Route::get('/mistakes', [AcademyProgressController::class, 'mistakes'])->name('mistakes');
            Route::post('/mistakes/{question}', [AcademyProgressController::class, 'retry'])->middleware('throttle:60,1')->name('mistakes.retry');
        });

        // Booking shared rooms (Phase 44): staff only, checked in the controller.
        Route::prefix('rooms')->name('school.rooms.')->group(function () {
            Route::get('/', [RoomController::class, 'index'])->name('index');
            Route::post('/', [RoomController::class, 'store'])->middleware('can:rooms.manage')->name('store');
            Route::get('/{room}', [RoomController::class, 'show'])->name('show');
            Route::put('/{room}', [RoomController::class, 'update'])->middleware('can:rooms.manage')->name('update');
            Route::post('/{room}/bookings', [RoomController::class, 'book'])->middleware('throttle:20,1')->name('book');
            Route::post('/bookings/{booking}/cancel', [RoomController::class, 'cancel'])->name('cancel');
        });

        // The visitor log at reception (Phase 43).
        Route::prefix('visitors')->name('school.visitors.')->middleware('can:visitors.manage')->group(function () {
            Route::get('/', [VisitorController::class, 'index'])->name('index');
            Route::post('/', [VisitorController::class, 'store'])->name('store');
            Route::get('/print', [VisitorController::class, 'print'])->name('print');
            Route::post('/sign-out-all', [VisitorController::class, 'signOutAll'])->name('sign-out-all');
            Route::post('/{visitor}/sign-out', [VisitorController::class, 'signOut'])->name('sign-out');
        });

        // Staff attendance (Phase 53).
        Route::prefix('staff-attendance')->name('school.staff-attendance.')->group(function () {
            Route::get('/mine', [StaffAttendanceController::class, 'mine'])->name('mine');
            Route::post('/check-in', [StaffAttendanceController::class, 'checkIn'])->middleware('throttle:10,1')->name('check-in');
            Route::post('/check-out', [StaffAttendanceController::class, 'checkOut'])->middleware('throttle:10,1')->name('check-out');
            Route::middleware('can:staff_attendance.manage')->group(function () {
                Route::get('/', [StaffAttendanceController::class, 'index'])->name('index');
                Route::put('/', [StaffAttendanceController::class, 'save'])->name('save');
                Route::post('/present-rest', [StaffAttendanceController::class, 'presentRest'])->name('present-rest');
                Route::put('/settings', [StaffAttendanceController::class, 'settings'])->name('settings');
                Route::get('/month', [StaffAttendanceController::class, 'month'])->name('month');
            });
        });

        // Admission applications (Phase 52).
        Route::prefix('applications')->name('school.applications.')->middleware('can:students.manage')->group(function () {
            Route::get('/', [ApplicationController::class, 'index'])->name('index');
            Route::put('/settings', [ApplicationController::class, 'settings'])->name('settings');
            Route::get('/{application}', [ApplicationController::class, 'show'])->name('show');
            Route::post('/{application}/interview', [ApplicationController::class, 'interview'])->name('interview');
            Route::post('/{application}/decide', [ApplicationController::class, 'decide'])->name('decide');
            Route::put('/{application}/note', [ApplicationController::class, 'note'])->name('note');
            Route::post('/{application}/admit', [ApplicationController::class, 'admit'])->name('admit');
        });

        // School fees (Phase 51).
        Route::prefix('fees')->name('school.fees.')->middleware('can:fees.manage')->group(function () {
            Route::get('/', [FeeController::class, 'index'])->name('index');
            Route::put('/instructions', [FeeController::class, 'saveInstructions'])->name('instructions');
            Route::post('/charges', [FeeController::class, 'storeCharge'])->name('charges.store');
            Route::get('/charges/{charge}', [FeeController::class, 'showCharge'])->name('charges.show');
            Route::put('/charges/{charge}', [FeeController::class, 'updateCharge'])->name('charges.update');
            Route::delete('/charges/{charge}', [FeeController::class, 'destroyCharge'])->name('charges.destroy');
            Route::post('/charges/{charge}/bill-new', [FeeController::class, 'billNew'])->name('charges.bill-new');
            Route::put('/bills/{bill}/discount', [FeeController::class, 'discount'])->name('bills.discount');
            Route::post('/find', [FeeController::class, 'find'])->name('find');
            Route::get('/students/{student}', [FeeController::class, 'student'])->name('students.show');
            Route::post('/students/{student}/payments', [FeeController::class, 'storePayment'])->middleware('throttle:30,1')->name('payments.store');
            Route::get('/receipts/{payment}', [FeeController::class, 'receipt'])->name('receipts.show');
            Route::post('/receipts/{payment}/void', [FeeController::class, 'void'])->name('receipts.void');
            Route::get('/owing', [FeeController::class, 'owing'])->name('owing');
            Route::post('/remind', [FeeController::class, 'remind'])->middleware('throttle:5,1')->name('remind');
            Route::get('/payments', [FeeController::class, 'payments'])->name('payments');
        });

        // School transport (Phase 41).
        Route::prefix('transport')->name('school.transport.')->middleware('can:transport.manage')->group(function () {
            Route::get('/', [TransportController::class, 'index'])->name('index');
            Route::post('/', [TransportController::class, 'store'])->name('store');
            Route::get('/{route}', [TransportController::class, 'show'])->name('show');
            Route::put('/{route}', [TransportController::class, 'update'])->name('update');
            Route::delete('/{route}', [TransportController::class, 'destroy'])->name('destroy');
            Route::get('/{route}/print', [TransportController::class, 'print'])->name('print');
            Route::post('/{route}/stops', [TransportController::class, 'storeStop'])->name('stops.store');
            Route::delete('/{route}/stops/{stop}', [TransportController::class, 'destroyStop'])->name('stops.destroy');
            Route::post('/{route}/riders', [TransportController::class, 'addRider'])->name('riders.store');
            Route::delete('/{route}/riders/{rider}', [TransportController::class, 'removeRider'])->name('riders.destroy');
            Route::post('/{route}/notices', [TransportController::class, 'notice'])->middleware('throttle:10,1')->name('notices.store');
        });

        // The school library (Phase 39).
        Route::prefix('library')->name('school.library.')->middleware('can:library.manage')->group(function () {
            Route::get('/', [LibraryController::class, 'index'])->name('index');
            Route::post('/books', [LibraryController::class, 'store'])->name('books.store');
            Route::get('/books/{book}', [LibraryController::class, 'show'])->name('books.show');
            Route::put('/books/{book}', [LibraryController::class, 'update'])->name('books.update');
            Route::delete('/books/{book}', [LibraryController::class, 'destroy'])->name('books.destroy');
            Route::post('/books/{book}/lend', [LibraryController::class, 'lend'])->name('books.lend');
            Route::get('/loans', [LibraryController::class, 'loans'])->name('loans');
            Route::post('/loans/remind', [LibraryController::class, 'remindAll'])->middleware('throttle:10,1')->name('loans.remind-all');
            Route::post('/loans/{loan}/return', [LibraryController::class, 'giveBack'])->name('loans.return');
            Route::post('/loans/{loan}/remind', [LibraryController::class, 'remind'])->name('loans.remind');
        });

        // Teacher absences and cover lessons (Phase 35).
        Route::prefix('cover')->name('school.cover.')->middleware('can:timetable.manage')->group(function () {
            Route::get('/', [CoverController::class, 'index'])->name('index');
            Route::post('/', [CoverController::class, 'store'])->name('store');
            Route::get('/sheet', [CoverController::class, 'sheet'])->name('sheet');
            Route::get('/{absence}', [CoverController::class, 'show'])->name('show');
            Route::put('/{absence}', [CoverController::class, 'update'])->name('update');
            Route::delete('/{absence}', [CoverController::class, 'destroy'])->name('destroy');
        });
        Route::middleware('can:timetable.manage')->group(function () {
            Route::post('/timetable/sections/{section}', [TimetableController::class, 'store'])->name('school.timetable.store');
            Route::delete('/timetable/sections/{section}/{entry}', [TimetableController::class, 'destroy'])->name('school.timetable.destroy');
        });

        // All guardians of the school (Phase 13).
        Route::prefix('guardians')->name('school.guardians.')->middleware('can:guardians.manage')->group(function () {
            Route::get('/', [GuardianController::class, 'index'])->name('index');
            Route::post('/verify', [GuardianController::class, 'verifyMany'])->middleware('throttle:20,1')->name('verify');
            Route::get('/{guardian}', [GuardianController::class, 'show'])->name('show');
            Route::put('/{guardian}', [GuardianController::class, 'update'])->name('update');
            Route::put('/{guardian}/links/{link}', [GuardianController::class, 'updateLink'])->name('links.update');
        });

        // Students, guardians and enrollment (Phase 2).
        Route::prefix('students')->name('school.students.')->group(function () {
            Route::middleware('can:students.manage')->group(function () {
                Route::get('/admit', [StudentController::class, 'create'])->name('create');
                Route::post('/', [StudentController::class, 'store'])->name('store');
                Route::get('/promote', [PromotionController::class, 'create'])->name('promote');
                Route::get('/id-cards/{section}', [IdCardController::class, 'section'])->name('id-cards');
                Route::get('/{student}/id-card', [IdCardController::class, 'student'])->name('id-card');
                Route::post('/promote', [PromotionController::class, 'store'])->name('promote.store');
                Route::get('/{student}/edit', [StudentController::class, 'edit'])->name('edit');
                Route::put('/{student}', [StudentController::class, 'update'])->name('update');
                Route::post('/{student}/photo', [PictureController::class, 'storePhoto'])->name('photo.store');
                Route::delete('/{student}/photo', [PictureController::class, 'destroyPhoto'])->name('photo.destroy');
                Route::post('/{student}/enrollments', [EnrollmentController::class, 'store'])->name('enroll');
                Route::post('/{student}/move', [EnrollmentController::class, 'move'])->name('move');
                Route::post('/{student}/leave', [EnrollmentController::class, 'leave'])->name('leave');
                Route::post('/{student}/export', [StudentController::class, 'export'])->middleware('throttle:10,1')->name('export');
            });

            Route::middleware('can:guardians.manage')->group(function () {
                Route::post('/{student}/guardians', [GuardianLinkController::class, 'store'])->name('guardians.store');
                Route::post('/{student}/guardians/{link}/verify', [GuardianLinkController::class, 'verify'])->name('guardians.verify');
                Route::delete('/{student}/guardians/{link}', [GuardianLinkController::class, 'destroy'])->name('guardians.destroy');
            });

            // Behaviour notes (Phase 34): teachers of the student, staff with
            // students.view or behaviour.manage (checked in the controller).
            Route::get('/{student}/behaviour', [StudentBehaviourController::class, 'index'])->name('behaviour');
            Route::post('/{student}/behaviour', [StudentBehaviourController::class, 'store'])->middleware('throttle:30,1')->name('behaviour.store');
            Route::delete('/{student}/behaviour/{note}', [StudentBehaviourController::class, 'destroy'])->name('behaviour.destroy');

            // Pickup list and early departures (Phase 38), checked in the controller.
            Route::get('/pickup-list/{section}', [StaffPickupController::class, 'sectionList'])->name('pickup-list');
            Route::get('/{student}/pickup', [StaffPickupController::class, 'show'])->name('pickup');
            Route::post('/{student}/pickup/departures', [StaffPickupController::class, 'depart'])->name('pickup.depart');
            Route::middleware('can:students.manage')->group(function () {
                Route::post('/{student}/pickup/contacts', [StaffPickupController::class, 'storeContact'])->name('pickup.contacts.store');
                Route::delete('/{student}/pickup/contacts/{contact}', [StaffPickupController::class, 'destroyContact'])->name('pickup.contacts.destroy');
            });

            // Health and emergency information (Phase 36), checked in the controller.
            Route::get('/{student}/health', [StudentHealthController::class, 'show'])->name('health');
            Route::put('/{student}/health', [StudentHealthController::class, 'update'])->name('health.update');

            // Registrars and report-card staff (checked in the controller).
            Route::get('/{student}/transcript', TranscriptController::class)->name('transcript');

            // Progress report: office, academic leaders, class teacher and the student's teachers (checked in the controller).
            Route::get('/{student}/progress', [StudentProgressController::class, 'show'])->name('progress');
            Route::get('/{student}/progress/print', [StudentProgressController::class, 'print'])->name('progress.print');

            // Shown to staff, the student and verified guardians (checked in the controller).
            Route::get('/{student}/photo', [PictureController::class, 'photo'])->name('photo');

            Route::middleware('can:students.view')->group(function () {
                Route::get('/', [StudentController::class, 'index'])->name('index');
                Route::get('/{student}', [StudentController::class, 'show'])->name('show');
            });
        });

        // CSV imports (permission checked per import type).
        Route::prefix('imports')->name('school.imports.')->group(function () {
            Route::get('/', [ImportController::class, 'index'])->name('index');
            Route::post('/', [ImportController::class, 'store'])->name('store');
            Route::get('/templates/{type}', [ImportController::class, 'template'])->name('template');
            Route::get('/{import}', [ImportController::class, 'show'])->name('show');
        });

        // Classes, attendance and course content (Phase 3). Access to a
        // single class or course is checked by its policy.
        Route::prefix('classes')->name('school.classes.')->group(function () {
            Route::get('/', [ClassController::class, 'index'])->name('index');
            Route::get('/{offering}', [ClassController::class, 'show'])->name('show');
            Route::get('/{offering}/attendance', [AttendanceController::class, 'take'])->name('attendance');
            Route::get('/{offering}/print/register', [PrintController::class, 'register'])->name('print.register');
            Route::post('/{offering}/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
            Route::post('/{offering}/course', [CourseController::class, 'storeForOffering'])->name('course.store');
            Route::get('/{offering}/progress', ClassProgressController::class)->name('progress');
            Route::get('/{offering}/diary', [DiaryController::class, 'index'])->name('diary');
            Route::post('/{offering}/diary', [DiaryController::class, 'store'])->name('diary.store');
            Route::delete('/{offering}/diary/{entry}', [DiaryController::class, 'destroy'])->name('diary.destroy');
            Route::get('/{offering}/behaviour', [ClassBehaviourController::class, 'index'])->name('behaviour');
            Route::post('/{offering}/behaviour', [ClassBehaviourController::class, 'store'])->middleware('throttle:30,1')->name('behaviour.store');
            Route::post('/{offering}/live-lessons', [LiveLessonController::class, 'store'])->middleware('throttle:20,1')->name('live-lessons.store');
            Route::get('/{offering}/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
            Route::post('/{offering}/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
            Route::get('/{offering}/assessments/create', [AssessmentController::class, 'create'])->name('assessments.create');
            Route::post('/{offering}/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
            Route::get('/{offering}/results', [ResultController::class, 'gradebook'])->name('results');
            Route::post('/{offering}/results/calculate', [ResultController::class, 'calculate'])->name('results.calculate');
            Route::put('/{offering}/results/remarks', [ResultController::class, 'remarks'])->name('results.remarks');
            Route::post('/{offering}/results/transition', [ResultController::class, 'transition'])->name('results.transition');
        });

        // Assignments, assessments, results and report cards (Phase 4).
        // Access to a class's work is checked by its policy.
        Route::name('school.')->group(function () {
            Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
            Route::get('/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
            Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
            Route::post('/assignments/{assignment}/publish', [AssignmentController::class, 'publish'])->name('assignments.publish');
            Route::post('/assignments/{assignment}/close', [AssignmentController::class, 'close'])->name('assignments.close');
            Route::post('/assignments/{assignment}/release', [AssignmentController::class, 'release'])->name('assignments.release');
            Route::put('/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('submissions.grade');
            Route::get('/submission-files/{file}/download', [AssignmentController::class, 'download'])
                ->middleware('signed')->name('submission-files.download');

            Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])->name('assessments.show');
            Route::get('/assessments/{assessment}/print', [PrintController::class, 'markSheet'])->name('assessments.print');
            Route::get('/assessments/{assessment}/edit', [AssessmentController::class, 'edit'])->name('assessments.edit');
            Route::put('/assessments/{assessment}', [AssessmentController::class, 'update'])->name('assessments.update');
            Route::post('/assessments/{assessment}/questions', [AssessmentController::class, 'storeQuestion'])->name('assessments.questions.store');
            Route::get('/assessments/{assessment}/bank', [QuestionBankController::class, 'pick'])->name('assessments.bank');
            Route::post('/assessments/{assessment}/bank', [QuestionBankController::class, 'add'])->name('assessments.bank.add');
            Route::post('/assessments/{assessment}/bank/draw', [QuestionBankController::class, 'draw'])->name('assessments.bank.draw');
            Route::post('/assessments/{assessment}/bank/keep', [QuestionBankController::class, 'keep'])->name('assessments.bank.keep');

            // School question bank (Phase 57).
            Route::get('/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
            Route::get('/question-bank/create', [QuestionBankController::class, 'create'])->name('question-bank.create');
            Route::post('/question-bank', [QuestionBankController::class, 'store'])->middleware('throttle:60,1')->name('question-bank.store');
            Route::get('/question-bank/{item}/edit', [QuestionBankController::class, 'edit'])->name('question-bank.edit');
            Route::put('/question-bank/{item}', [QuestionBankController::class, 'update'])->name('question-bank.update');
            Route::delete('/question-bank/{item}', [QuestionBankController::class, 'destroy'])->name('question-bank.destroy');
            Route::delete('/assessments/{assessment}/questions/{question}', [AssessmentController::class, 'destroyQuestion'])->name('assessments.questions.destroy');
            Route::put('/assessments/{assessment}/marks', [AssessmentController::class, 'marks'])->name('assessments.marks');
            Route::post('/assessments/{assessment}/status', [AssessmentController::class, 'status'])->name('assessments.status');
            Route::post('/assessments/{assessment}/correct', [AssessmentController::class, 'correct'])->name('assessments.correct');
            Route::put('/answers/{answer}/mark', [AssessmentController::class, 'markAnswer'])->name('answers.mark');

            Route::get('/results', [ResultController::class, 'overview'])->name('results.index');

            Route::get('/report-cards', [ReportCardController::class, 'index'])->name('report-cards.index');
            Route::post('/report-cards/generate', [ReportCardController::class, 'generate'])->name('report-cards.generate');
            Route::post('/report-cards/publish', [ReportCardController::class, 'publish'])->name('report-cards.publish');
            Route::middleware('can:report_cards.manage')->group(function () {
                Route::get('/year-end', [YearEndController::class, 'index'])->name('year-end.index');
                Route::put('/year-end/{section}', [YearEndController::class, 'update'])->name('year-end.update');
                Route::post('/year-end/{section}/accept', [YearEndController::class, 'accept'])->name('year-end.accept');
            });
            Route::get('/report-cards/{card}/download', [ReportCardController::class, 'download'])
                ->middleware('signed')->name('report-cards.download');

            Route::middleware('can:grading.manage')->group(function () {
                Route::get('/grading', [GradingScaleController::class, 'index'])->name('grading.index');
                Route::get('/grading/create', [GradingScaleController::class, 'create'])->name('grading.create');
                Route::post('/grading', [GradingScaleController::class, 'store'])->name('grading.store');
                Route::get('/grading/{scale}/edit', [GradingScaleController::class, 'edit'])->name('grading.edit');
                Route::put('/grading/{scale}', [GradingScaleController::class, 'update'])->name('grading.update');
                Route::post('/grading/{scale}/default', [GradingScaleController::class, 'makeDefault'])->name('grading.default');
            });
        });

        Route::post('/live-lessons/{lesson}/cancel', [LiveLessonController::class, 'cancel'])->name('school.live-lessons.cancel');

        // Absence notes (Phase 14).
        Route::prefix('absence-notes')->name('school.absence-notes.')->middleware('can:attendance.approve')->group(function () {
            Route::get('/', [AbsenceNoteController::class, 'index'])->name('index');
            Route::post('/', [AbsenceNoteController::class, 'store'])->name('store');
            Route::post('/{note}/review', [AbsenceNoteController::class, 'review'])->name('review');
        });

        Route::prefix('attendance')->name('school.attendance.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::get('/{session}', [AttendanceController::class, 'show'])->name('show');
            Route::middleware('can:attendance.approve')->group(function () {
                Route::post('/{session}/approve', [AttendanceController::class, 'approve'])->name('approve');
                Route::put('/records/{record}', [AttendanceController::class, 'correct'])->name('correct');
            });
        });

        Route::prefix('courses')->name('school.courses.')->group(function () {
            Route::get('/', [CourseController::class, 'index'])->name('index');
            Route::get('/{course}', [CourseController::class, 'show'])->name('show');
            Route::put('/{course}', [CourseController::class, 'update'])->name('update');
            Route::post('/{course}/modules', [CourseController::class, 'storeModule'])->name('modules.store');
        });

        Route::name('school.')->group(function () {
            Route::put('/modules/{module}', [CourseController::class, 'updateModule'])->name('modules.update');
            Route::delete('/modules/{module}', [CourseController::class, 'destroyModule'])->name('modules.destroy');
            Route::get('/modules/{module}/lessons/create', [LessonController::class, 'create'])->name('lessons.create');
            Route::post('/modules/{module}/lessons', [LessonController::class, 'store'])->name('lessons.store');
            Route::get('/lessons/{lesson}/edit', [LessonController::class, 'edit'])->name('lessons.edit');
            Route::put('/lessons/{lesson}', [LessonController::class, 'update'])->name('lessons.update');
            Route::post('/lessons/{lesson}/publish', [LessonController::class, 'publish'])->name('lessons.publish');
            Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');
            Route::post('/lessons/{lesson}/resources', [LessonController::class, 'storeResource'])->name('lessons.resources.store');
            Route::delete('/lessons/{lesson}/resources/{resource}', [LessonController::class, 'destroyResource'])->name('lessons.resources.destroy');
            Route::post('/lessons/{lesson}/questions', [LessonController::class, 'storeQuestion'])->name('lessons.questions.store');
            Route::delete('/lessons/{lesson}/questions/{question}', [LessonController::class, 'destroyQuestion'])->name('lessons.questions.destroy');
            Route::get('/resources/{resource}/download', [ResourceController::class, 'download'])
                ->middleware('signed')->name('resources.download');
        });

        // EduTube: the school's video library.
        Route::prefix('videos')->name('school.videos.')->group(function () {
            Route::get('/', [VideoController::class, 'index'])->name('index');
            Route::get('/create', [VideoController::class, 'create'])->name('create');
            Route::post('/', [VideoController::class, 'store'])->name('store');
            Route::get('/moderation', [VideoController::class, 'moderation'])->name('moderation');
            Route::post('/reports/{report}/dismiss', [VideoController::class, 'dismiss'])->name('reports.dismiss');
            Route::get('/{video}', [VideoController::class, 'show'])->name('show');
            Route::get('/{video}/edit', [VideoController::class, 'edit'])->name('edit');
            Route::put('/{video}', [VideoController::class, 'update'])->name('update');
            Route::delete('/{video}', [VideoController::class, 'destroy'])->name('destroy');
            Route::post('/{video}/publish', [VideoController::class, 'publish'])->name('publish');
            Route::post('/{video}/report', [VideoController::class, 'report'])->middleware('throttle:10,1')->name('report');
            Route::post('/{video}/progress', [VideoController::class, 'progress'])->middleware('throttle:60,1')->name('progress');
            Route::post('/{video}/block', [VideoController::class, 'block'])->name('block');
            Route::post('/{video}/restore', [VideoController::class, 'restore'])->name('restore');
            Route::get('/{video}/stream', [VideoController::class, 'stream'])->middleware('signed')->name('stream');
        });

        // The student's own learning area.
        Route::prefix('learn')->name('learn.')->group(function () {
            Route::get('/', [LearnController::class, 'index'])->name('index');
            Route::get('/diary', LearnDiaryController::class)->name('diary');
            Route::get('/notes', LearnBehaviourController::class)->name('behaviour');
            Route::get('/library', LearnLibraryController::class)->name('library');
            Route::get('/clubs', [LearnClubController::class, 'index'])->name('clubs');
            Route::post('/clubs/{club}/join', [LearnClubController::class, 'join'])->middleware('throttle:20,1')->name('clubs.join');
            Route::post('/clubs/{club}/leave', [LearnClubController::class, 'leave'])->name('clubs.leave');
            Route::get('/courses/{course}', [LearnController::class, 'course'])->name('courses.show');
            Route::get('/lessons/{lesson}', [LearnController::class, 'lesson'])->name('lessons.show');
            Route::post('/lessons/{lesson}/complete', [LearnController::class, 'complete'])->name('lessons.complete');
            Route::post('/lessons/{lesson}/check', [LearnController::class, 'check'])->middleware('throttle:30,1')->name('lessons.check');
            Route::get('/assignments', [WorkController::class, 'assignments'])->name('assignments.index');
            Route::get('/assignments/{assignment}', [WorkController::class, 'assignment'])->name('assignments.show');
            Route::post('/assignments/{assignment}/submit', [WorkController::class, 'submit'])->name('assignments.submit');
            Route::get('/quizzes/{assessment}', [WorkController::class, 'quiz'])->name('quizzes.show');
            Route::post('/quizzes/{assessment}/start', [WorkController::class, 'startQuiz'])->name('quizzes.start');
            Route::post('/quizzes/{assessment}/save', [WorkController::class, 'saveQuiz'])->middleware('throttle:120,1')->name('quizzes.save');
            Route::post('/quizzes/{assessment}/submit', [WorkController::class, 'submitQuiz'])->name('quizzes.submit');
            Route::get('/results', [WorkController::class, 'results'])->name('results');
            Route::get('/progress', LearnProgressController::class)->name('progress');
        });

        // Announcements (everyone reads; writing is checked in the controller).
        Route::prefix('announcements')->name('school.announcements.')->group(function () {
            Route::get('/', [AnnouncementController::class, 'index'])->name('index');
            Route::get('/manage', [AnnouncementController::class, 'manage'])->name('manage');
            Route::get('/create', [AnnouncementController::class, 'create'])->name('create');
            Route::post('/', [AnnouncementController::class, 'store'])->name('store');
            Route::get('/{announcement}', [AnnouncementController::class, 'show'])->name('show');
            Route::get('/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('edit');
            Route::put('/{announcement}', [AnnouncementController::class, 'update'])->name('update');
            Route::post('/{announcement}/archive', [AnnouncementController::class, 'archive'])->name('archive');
        });

        // Account help for a member (Phase 10): permission checked per member.
        Route::get('/members/{membership}/account', [AccountHelpController::class, 'show'])->name('school.members.account.show');
        Route::prefix('members/{membership}/account')->name('school.members.account.')->middleware('throttle:10,1')->group(function () {
            Route::put('/email', [AccountHelpController::class, 'email'])->name('email');
            Route::post('/invitation', [AccountHelpController::class, 'invitation'])->name('invitation');
            Route::delete('/two-factor', [AccountHelpController::class, 'twoFactor'])->name('two-factor');
        });

        // Weekly timetables for students and teachers (Phase 11).
        Route::get('/my-timetable', [TimetableViewController::class, 'mine'])->name('timetable.mine');

        // School calendar (Phase 10): everyone reads; staff-only events are filtered.
        Route::prefix('calendar')->name('school.calendar.')->group(function () {
            Route::get('/', [CalendarController::class, 'index'])->name('index');
            Route::middleware('can:calendar.manage')->group(function () {
                Route::get('/create', [CalendarController::class, 'create'])->name('create');
                Route::post('/', [CalendarController::class, 'store'])->name('store');
                Route::get('/{event}/edit', [CalendarController::class, 'edit'])->name('edit');
                Route::put('/{event}', [CalendarController::class, 'update'])->name('update');
                Route::delete('/{event}', [CalendarController::class, 'destroy'])->name('destroy');
            });
        });

        // Reports (Phase 5): permission checked per report.
        Route::get('/reports', [ReportController::class, 'index'])->name('school.reports.index');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('school.reports.show');

        // Parent portal (Phase 5): verified children only, checked per child.
        Route::prefix('family')->name('family.')->group(function () {
            Route::get('/', [FamilyController::class, 'index'])->name('index');
            Route::get('/{student}', [FamilyController::class, 'show'])->name('show');
            Route::get('/{student}/timetable', [TimetableViewController::class, 'child'])->name('timetable');
            Route::get('/{student}/absences', [FamilyAbsenceNoteController::class, 'index'])->name('absences.index');
            Route::post('/{student}/absences', [FamilyAbsenceNoteController::class, 'store'])->middleware('throttle:10,1')->name('absences.store');
            Route::post('/{student}/absences/{note}/withdraw', [FamilyAbsenceNoteController::class, 'withdraw'])->name('absences.withdraw');
            Route::get('/{student}/meetings', [FamilyMeetingController::class, 'index'])->name('meetings');
            Route::get('/{student}/diary', FamilyDiaryController::class)->name('diary');
            Route::get('/{student}/notes', FamilyBehaviourController::class)->name('behaviour');
            Route::get('/{student}/health', [FamilyHealthController::class, 'show'])->name('health');
            Route::get('/{student}/library', FamilyLibraryController::class)->name('library');
            Route::get('/{student}/clubs', FamilyClubController::class)->name('clubs');
            Route::get('/{student}/bus', FamilyTransportController::class)->name('transport');
            Route::get('/{student}/fees', [FamilyFeeController::class, 'show'])->name('fees');
            Route::get('/{student}/progress', [FamilyProgressController::class, 'show'])->name('progress');
            Route::get('/{student}/week', FamilyWeekController::class)->name('week');
            Route::get('/{student}/progress/print', [FamilyProgressController::class, 'print'])->name('progress.print');
            Route::get('/{student}/fees/receipts/{payment}', [FamilyFeeController::class, 'receipt'])->name('fees.receipt');
            Route::get('/{student}/permission-slips', [FamilyConsentController::class, 'index'])->name('consent');
            Route::get('/{student}/pickup', [FamilyPickupController::class, 'show'])->name('pickup');
            Route::post('/{student}/pickup', [FamilyPickupController::class, 'store'])->middleware('throttle:20,1')->name('pickup.store');
            Route::delete('/{student}/pickup/{contact}', [FamilyPickupController::class, 'destroy'])->name('pickup.destroy');
            Route::post('/{student}/permission-slips/{consent}', [FamilyConsentController::class, 'respond'])->middleware('throttle:20,1')->name('consent.respond');
            Route::put('/{student}/health', [FamilyHealthController::class, 'update'])->middleware('throttle:20,1')->name('health.update');
            Route::post('/{student}/meetings', [FamilyMeetingController::class, 'book'])->middleware('throttle:20,1')->name('meetings.book');
            Route::post('/{student}/meetings/{slot}/cancel', [FamilyMeetingController::class, 'cancel'])->name('meetings.cancel');
        });

        // Messages between staff and guardians (Phase 8), checked in the controller.
        Route::prefix('messages')->name('messages.')->group(function () {
            Route::get('/', [MessageController::class, 'index'])->name('index');
            Route::get('/new', [MessageController::class, 'create'])->name('create');
            Route::post('/', [MessageController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::get('/reports', [MessageController::class, 'reports'])->name('reports');
            Route::post('/reports/{report}', [MessageController::class, 'resolve'])->name('reports.resolve');
            Route::get('/{conversation}', [MessageController::class, 'show'])->name('show');
            Route::post('/{conversation}', [MessageController::class, 'reply'])->middleware('throttle:20,1')->name('reply');
            Route::post('/{conversation}/{message}/report', [MessageController::class, 'report'])->middleware('throttle:10,1')->name('report');
        });

        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
            Route::get('/settings', [NotificationController::class, 'preferences'])->name('preferences');
            Route::put('/settings', [NotificationController::class, 'updatePreferences'])->name('preferences.update');
            Route::post('/{notification}', [NotificationController::class, 'open'])->name('open');
        });
    });
});
