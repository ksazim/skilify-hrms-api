<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Attendance\EmployeeAttendanceController;
use App\Http\Controllers\Api\Attendance\AdminAttendanceController;
use App\Http\Controllers\Api\Attendance\AttendanceLogController;
use App\Http\Controllers\Api\Attendance\AttendanceSummaryController;
use App\Http\Controllers\Api\Attendance\AttendanceProcessController;

Route::middleware(['auth:sanctum'])->group(function () {

    Route::prefix('employee')->group(function () {

        Route::post('/clock-in',
            [EmployeeAttendanceController::class, 'clockIn'])
            ->middleware('permission:create attendance');

        Route::post('/clock-out',
            [EmployeeAttendanceController::class, 'clockOut'])
            ->middleware('permission:create attendance');

        Route::get('/today-status',
            [EmployeeAttendanceController::class, 'todayStatus'])
            ->middleware('permission:view attendance');

        Route::get('/logs',
            [EmployeeAttendanceController::class, 'logs'])
            ->middleware('permission:view attendance');
    });

    Route::prefix('admin')->group(function () {

        Route::get('/today-employees',
            [AdminAttendanceController::class, 'todayEmployees'])
            ->middleware('permission:view todays employee');

        Route::post('/update',
            [AdminAttendanceController::class, 'updateAttendance'])
            ->middleware('permission:edit attendance');

        Route::get('/summaries',
            [AttendanceSummaryController::class, 'list'])
            ->middleware('permission:view attendance summary');
    });

    Route::prefix('logs')->group(function () {

        Route::get('/',
            [AttendanceLogController::class, 'list'])
            ->middleware('permission:view attendance');
    });

    Route::prefix('process')->group(function () {

        Route::get('/run',
            [AttendanceProcessController::class, 'run'])
            ->middleware('permission:run attendance process');
    });
});