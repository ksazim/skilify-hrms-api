<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Payroll\PayrollController;

Route::middleware(['auth:sanctum'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Payroll
    |--------------------------------------------------------------------------
    */

    Route::get('/',
        [PayrollController::class, 'index'])
        ->middleware('permission:view payroll');

    Route::get('/{id}',
        [PayrollController::class, 'show'])
        ->middleware('permission:view payroll');

    Route::post('/generate',
        [PayrollController::class, 'generate'])
        ->middleware('permission:create payroll');

    Route::post('/{id}/mark-paid',
        [PayrollController::class, 'markAsPaid'])
        ->middleware('permission:mark paid payroll');

    Route::delete('/{id}',
        [PayrollController::class, 'destroy'])
        ->middleware('permission:delete payroll');
});