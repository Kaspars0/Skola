<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('grades.index'));

Route::middleware(['auth', 'verified', 'school'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('grades.index'))->name('dashboard');

    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    Route::middleware('role:admin,teacher')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');

        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
        Route::put('/grades/{grade}', [GradeController::class, 'update'])->name('grades.update');
        Route::delete('/grades/{grade}', [GradeController::class, 'destroy'])->name('grades.destroy');

        Route::post('/absences', [AbsenceController::class, 'store'])->name('absences.store');
        Route::delete('/absences/{absence}', [AbsenceController::class, 'destroy'])->name('absences.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
