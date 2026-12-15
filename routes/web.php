<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LeaveCalendarController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReportController;

// Вход и изход
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Защитени маршрути
Route::middleware(['auth'])->group(function () {
    Route::get('/', function () {
        return redirect('/calendar');
    });

    // Календар и отпуски
    Route::get('/calendar', [LeaveCalendarController::class, 'index'])->name('calendar.index');
    Route::post('/leaves/store', [LeaveCalendarController::class, 'store'])->name('leaves.store');
    Route::post('/leaves/{id}/status', [LeaveCalendarController::class, 'updateStatus'])->name('leaves.status');
    Route::delete('/leaves/{id}/cancel', [LeaveCalendarController::class, 'cancel'])->name('leaves.cancel');

    // Справки (ADMIN и MANAGER - зам.-директор и ЗАС)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Личен профил (за всички)
    Route::get('/my-profile', [EmployeeController::class, 'myProfile'])->name('employees.profile');

    // Управление на служители (само за ADMIN / Директор)
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::post('/employees/{id}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{id}/terminate', [EmployeeController::class, 'terminate'])->name('employees.terminate');
    Route::post('/employees/{id}/acting-director', [EmployeeController::class, 'toggleActingDirector'])->name('employees.actingDirector');
    Route::post('/employees/{id}/trainings', [EmployeeController::class, 'addTraining'])->name('employees.trainings');
    Route::post('/employees/{id}/reviews', [EmployeeController::class, 'addReview'])->name('employees.reviews');
    Route::post('/employees/{id}/attendance', [EmployeeController::class, 'addAttendance'])->name('employees.attendance');
});