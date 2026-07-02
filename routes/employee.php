<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Employee\EmployeeController;

Route::prefix('employees')
    ->middleware(['auth:sanctum'])
    ->group(function () {

        Route::get('/',
            [EmployeeController::class, 'list'])
            ->middleware('permission:view employee');

        Route::get('/{id}',
            [EmployeeController::class, 'single'])
            ->middleware('permission:view employee');

        Route::post('/save-step',
            [EmployeeController::class, 'saveStep'])
            ->middleware('permission:create employee');

        Route::post('/submit',
            [EmployeeController::class, 'submitFinal'])
            ->middleware('permission:create employee');

        Route::post('/{id}/step',
            [EmployeeController::class, 'updateStep'])
            ->middleware('permission:edit employee');

        Route::delete('/{id}',
            [EmployeeController::class, 'destroy'])
            ->middleware('permission:delete employee');

        Route::post('/{id}/restore',
            [EmployeeController::class, 'restore'])
            ->middleware('permission:restore employee');
    });