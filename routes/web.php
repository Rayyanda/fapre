<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\{UnitController, FileManagerController};
use App\Http\Controllers\{AcademicYearController, CalendarController, KpiController, MyKpiController};
use App\Http\Controllers\{AuthController, UserController};

Route::redirect('/', '/files');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// routes/web.php (khusus superadmin, hapus setelah token didapat)
Route::middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('/google/connect', [GoogleAuthController::class, 'connect']);
    Route::get('/google/callback', [GoogleAuthController::class, 'callback']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/units', [UnitController::class, 'index'])->name('units.index');
        Route::post('/units', [UnitController::class, 'store'])->name('units.store');
    });

    Route::middleware('permission:user.manage|user.manage.unit')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/feed', [CalendarController::class, 'feed'])->name('calendar.feed');

    Route::get('/my-kpis', [MyKpiController::class, 'index'])->name('my-kpis.index');
    Route::post('/my-kpis/{assignment}/upload', [MyKpiController::class, 'upload'])->name('my-kpis.upload');
    Route::delete('/my-kpis/{assignment}/files/{file}', [MyKpiController::class, 'removeFile'])->name('my-kpis.remove');

    // Admin akademik
    Route::middleware('permission:academic.manage')->group(function () {
        Route::get('/academic/years', [AcademicYearController::class, 'index'])->name('years.index');
        Route::post('/academic/years', [AcademicYearController::class, 'store'])->name('years.store');
        Route::patch('/academic/years/{year}/activate', [AcademicYearController::class, 'activate'])->name('years.activate');
        Route::post('/academic/years/{year}/semesters', [AcademicYearController::class, 'storeSemester'])->name('semesters.store');
        Route::delete('/academic/semesters/{semester}', [AcademicYearController::class, 'destroySemester'])->name('semesters.destroy');

        Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');
        Route::delete('/calendar/{item}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
    });

    // KPI
    Route::middleware('permission:kpi.manage')->group(function () {
        Route::post('/kpis', [KpiController::class, 'store'])->name('kpis.store');
        Route::post('/kpis/{kpi}/sync', [KpiController::class, 'sync'])->name('kpis.sync');
        Route::patch('/kpis/{kpi}/toggle', [KpiController::class, 'toggle'])->name('kpis.toggle');
        Route::delete('/kpis/{kpi}', [KpiController::class, 'destroy'])->name('kpis.destroy');
    });
    Route::middleware('permission:kpi.manage|kpi.view.all|kpi.view.unit')->group(function () {
        Route::get('/kpis', [KpiController::class, 'index'])->name('kpis.index');
        Route::get('/kpis/{kpi}', [KpiController::class, 'show'])->name('kpis.show');
    });

    // Route::get('/events', [EventController::class, 'index'])->name('events.index');
    // Route::post('/events', [EventController::class, 'store'])->middleware('permission:event.manage')->name('events.store');
    // Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    // Route::delete('/events/{event}', [EventController::class, 'destroy'])->middleware('permission:event.manage')->name('events.destroy');

    // Route::post('/events/{event}/requirements', [RequirementController::class, 'store'])->middleware('permission:event.manage')->name('requirements.store');
    // Route::delete('/requirements/{requirement}', [RequirementController::class, 'destroy'])->middleware('permission:event.manage')->name('requirements.destroy');
    // Route::post('/requirements/{requirement}/files', [RequirementController::class, 'attach'])->name('requirements.attach');
    // Route::delete('/requirements/{requirement}/files/{file}', [RequirementController::class, 'detach'])->name('requirements.detach');

    Route::post('/files/folder', [FileManagerController::class, 'storeFolder'])->name('files.folder.store');
    Route::post('/files/upload', [FileManagerController::class, 'upload'])->name('files.upload');
    Route::get('/files/download/{file}', [FileManagerController::class, 'download'])->name('files.download');
    Route::delete('/files/item/{file}', [FileManagerController::class, 'destroyFile'])->name('files.destroy');
    Route::delete('/folders/{folder}', [FileManagerController::class, 'destroyFolder'])->name('folders.destroy');

    Route::get('/files/{folder?}', [FileManagerController::class, 'index'])->name('files.index');
});
