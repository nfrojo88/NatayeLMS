<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Platform\SchoolController;
use App\Http\Controllers\School\Academics\AcademicYearController;
use App\Http\Controllers\School\Academics\OfferingController;
use App\Http\Controllers\School\Academics\SectionController;
use App\Http\Controllers\School\Academics\StructureController;
use App\Http\Controllers\School\Academics\SubjectController;
use App\Http\Controllers\School\ImportController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\School\StaffController;
use App\Http\Controllers\School\Students\EnrollmentController;
use App\Http\Controllers\School\Students\GuardianLinkController;
use App\Http\Controllers\School\Students\PromotionController;
use App\Http\Controllers\School\Students\StudentController;
use App\Http\Controllers\School\TimetableController;
use App\Http\Controllers\SchoolSelectionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Invitation links (signed, valid for a limited time).
Route::middleware(['guest', 'signed', 'throttle:10,1'])->group(function () {
    Route::get('/invitations/{user}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{user}', [InvitationController::class, 'store'])->name('invitations.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/schools/select', [SchoolSelectionController::class, 'index'])->name('schools.select');
    Route::post('/schools/select', [SchoolSelectionController::class, 'store'])->name('schools.select.store');

    // Platform Super Admin: works across schools.
    Route::middleware('can:platform.manage')->prefix('platform')->name('platform.')->group(function () {
        Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
        Route::get('/schools/create', [SchoolController::class, 'create'])->name('schools.create');
        Route::post('/schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::get('/schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
        Route::patch('/schools/{school}/status', [SchoolController::class, 'updateStatus'])->name('schools.status');
    });

    // Everything below runs inside the current school.
    Route::middleware('school')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::middleware('can:school.settings.manage')->group(function () {
            Route::get('/school/settings', [SettingsController::class, 'edit'])->name('school.settings.edit');
            Route::put('/school/settings', [SettingsController::class, 'update'])->name('school.settings.update');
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
                Route::post('/sections/{section}/offerings', [OfferingController::class, 'store'])->name('offerings.store');
                Route::put('/offerings/{offering}/teacher', [OfferingController::class, 'updateTeacher'])->name('offerings.teacher');
                Route::delete('/offerings/{offering}', [OfferingController::class, 'destroy'])->name('offerings.destroy');
            });
        });

        // Timetables (Phase 2).
        Route::get('/timetable/sections/{section}', [TimetableController::class, 'show'])
            ->middleware('can:timetable.view')->name('school.timetable.show');
        Route::middleware('can:timetable.manage')->group(function () {
            Route::post('/timetable/sections/{section}', [TimetableController::class, 'store'])->name('school.timetable.store');
            Route::delete('/timetable/sections/{section}/{entry}', [TimetableController::class, 'destroy'])->name('school.timetable.destroy');
        });

        // Students, guardians and enrollment (Phase 2).
        Route::prefix('students')->name('school.students.')->group(function () {
            Route::middleware('can:students.manage')->group(function () {
                Route::get('/admit', [StudentController::class, 'create'])->name('create');
                Route::post('/', [StudentController::class, 'store'])->name('store');
                Route::get('/promote', [PromotionController::class, 'create'])->name('promote');
                Route::post('/promote', [PromotionController::class, 'store'])->name('promote.store');
                Route::get('/{student}/edit', [StudentController::class, 'edit'])->name('edit');
                Route::put('/{student}', [StudentController::class, 'update'])->name('update');
                Route::post('/{student}/enrollments', [EnrollmentController::class, 'store'])->name('enroll');
                Route::post('/{student}/move', [EnrollmentController::class, 'move'])->name('move');
                Route::post('/{student}/leave', [EnrollmentController::class, 'leave'])->name('leave');
            });

            Route::middleware('can:guardians.manage')->group(function () {
                Route::post('/{student}/guardians', [GuardianLinkController::class, 'store'])->name('guardians.store');
                Route::post('/{student}/guardians/{link}/verify', [GuardianLinkController::class, 'verify'])->name('guardians.verify');
                Route::delete('/{student}/guardians/{link}', [GuardianLinkController::class, 'destroy'])->name('guardians.destroy');
            });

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
    });
});
