<?php

use App\Http\Controllers\Api\V1\AcademyController;
use App\Http\Controllers\Api\V1\AcademyPracticeController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CalendarController;
use App\Http\Controllers\Api\V1\FamilyController;
use App\Http\Controllers\Api\V1\InboxController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\VideoController;
use Illuminate\Support\Facades\Route;

/*
| Mobile app API, version 1. Sign in with POST /api/v1/auth/token and send
| the token as "Authorization: Bearer …". School-scoped endpoints take the
| school in the X-School-Id header (optional for users of one school).
| Messages follow Accept-Language (en, am), then the user's saved language.
*/
Route::prefix('v1')->name('api.v1.')->middleware('api.locale')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'token'])->middleware('throttle:6,1')->name('auth.token');

    Route::middleware(['auth:sanctum', 'api.active', 'api.locale', 'throttle:120,1'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::middleware('api.school')->group(function () {
            Route::get('/notifications', [InboxController::class, 'notifications'])->name('notifications.index');
            Route::post('/notifications/{notification}/read', [InboxController::class, 'markRead'])->name('notifications.read');
            Route::get('/announcements', [InboxController::class, 'announcements'])->name('announcements.index');
            Route::post('/announcements/{announcement}/read', [InboxController::class, 'readAnnouncement'])->name('announcements.read');
            Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
            Route::get('/resources/{resource}/download', [InboxController::class, 'download'])->name('resources.download');

            Route::prefix('student')->name('student.')->group(function () {
                Route::get('/courses', [StudentController::class, 'courses'])->name('courses.index');
                Route::get('/courses/{course}', [StudentController::class, 'course'])->name('courses.show');
                Route::get('/lessons/{lesson}', [StudentController::class, 'lesson'])->name('lessons.show');
                Route::post('/lessons/{lesson}/complete', [StudentController::class, 'complete'])->name('lessons.complete');
                Route::get('/assignments', [StudentController::class, 'assignments'])->name('assignments.index');
                Route::get('/results', [StudentController::class, 'results'])->name('results');
                Route::get('/timetable', [StudentController::class, 'timetable'])->name('timetable');
                Route::get('/agenda', [StudentController::class, 'agenda'])->name('agenda');
                Route::get('/diary', [StudentController::class, 'diary'])->name('diary');
            });

            Route::get('/children', [FamilyController::class, 'index'])->name('children.index');
            Route::get('/children/{student}', [FamilyController::class, 'show'])->name('children.show');
            Route::get('/children/{student}/timetable', [FamilyController::class, 'timetable'])->name('children.timetable');
            Route::get('/children/{student}/agenda', [FamilyController::class, 'agenda'])->name('children.agenda');
            Route::get('/children/{student}/absences', [FamilyController::class, 'absences'])->name('children.absences');
            Route::get('/children/{student}/diary', [FamilyController::class, 'diary'])->name('children.diary');
            Route::get('/children/{student}/fees', [FamilyController::class, 'fees'])->name('children.fees');
            Route::get('/children/{student}/progress', [FamilyController::class, 'progress'])->name('children.progress');
            Route::get('/children/{student}/week', [FamilyController::class, 'week'])->name('children.week');
            Route::post('/children/{student}/absences', [FamilyController::class, 'reportAbsence'])->middleware('throttle:10,1')->name('children.absences.store');

            Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
            Route::get('/videos/{video}', [VideoController::class, 'show'])->name('videos.show');
            Route::get('/videos/{video}/stream', [VideoController::class, 'stream'])->name('videos.stream');
            Route::post('/videos/{video}/progress', [VideoController::class, 'progress'])->name('videos.progress');

            // Nataye Academy (Phase 48).
            Route::prefix('academy')->name('academy.')->group(function () {
                Route::get('/', [AcademyController::class, 'status'])->name('status');
                Route::get('/plan', [AcademyController::class, 'plan'])->name('plan');
                Route::put('/plan', [AcademyController::class, 'savePlan'])->name('plan.save');
                Route::post('/redeem', [AcademyController::class, 'redeem'])->middleware('throttle:10,1')->name('redeem');
                Route::post('/requests', [AcademyController::class, 'request'])->middleware('throttle:5,1')->name('requests.store');
                Route::get('/courses', [AcademyController::class, 'courses'])->name('courses.index');
                Route::get('/courses/{course}', [AcademyController::class, 'course'])->name('courses.show');
                Route::get('/lessons/{lesson}', [AcademyController::class, 'lesson'])->name('lessons.show');
                Route::get('/lessons/{lesson}/stream', [AcademyController::class, 'stream'])->name('lessons.stream');
                Route::post('/lessons/{lesson}/complete', [AcademyController::class, 'complete'])->name('lessons.complete');
                Route::get('/certificates', [AcademyController::class, 'certificates'])->name('certificates.index');

                Route::get('/practice', [AcademyPracticeController::class, 'sets'])->name('practice.index');
                Route::get('/practice/{set}', [AcademyPracticeController::class, 'set'])->name('practice.show');
                Route::post('/practice/{set}/start', [AcademyPracticeController::class, 'start'])->name('practice.start');
                Route::get('/attempts/{attempt}', [AcademyPracticeController::class, 'attempt'])->name('attempts.show');
                Route::post('/attempts/{attempt}/answer', [AcademyPracticeController::class, 'answer'])->name('attempts.answer');
                Route::post('/attempts/{attempt}/submit', [AcademyPracticeController::class, 'submit'])->name('attempts.submit');
                Route::get('/progress', [AcademyPracticeController::class, 'progress'])->name('progress');
                Route::get('/mistakes', [AcademyPracticeController::class, 'mistakes'])->name('mistakes');
                Route::post('/mistakes/{question}', [AcademyPracticeController::class, 'retry'])->name('mistakes.retry');
            });
        });
    });
});
