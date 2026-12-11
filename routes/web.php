<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Platform\SchoolController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\School\StaffController;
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
        });
    });
});
