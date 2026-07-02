<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Leave\LeavePolicyController;
use App\Http\Controllers\Api\Leave\LeavePolicyAssignmentController;
use App\Http\Controllers\Api\Leave\LeaveBalanceController;
use App\Http\Controllers\Api\Leave\LeaveRequestController;
use App\Http\Controllers\Api\Leave\LeaveApprovalController;
use App\Http\Controllers\Api\Leave\LeaveApprovalHierarchyController;

Route::middleware(['auth:sanctum'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Leave Policies
    |--------------------------------------------------------------------------
    */

    Route::prefix('policies')->group(function () {

        Route::get('/',
            [LeavePolicyController::class, 'list'])
            ->middleware('permission:view leave policy');

        Route::get('/company/{company_id}',
            [LeavePolicyController::class, 'listByCompany'])
            ->middleware('permission:view leave policy');

        Route::get('/{id}',
            [LeavePolicyController::class, 'single'])
            ->middleware('permission:view leave policy');

        Route::post('/',
            [LeavePolicyController::class, 'store'])
            ->middleware('permission:create leave policy');

        Route::put('/{id}',
            [LeavePolicyController::class, 'update'])
            ->middleware('permission:edit leave policy');

        Route::delete('/{id}',
            [LeavePolicyController::class, 'destroy'])
            ->middleware('permission:delete leave policy');
    });

    /*
    |--------------------------------------------------------------------------
    | Leave Policy Assignments
    |--------------------------------------------------------------------------
    */

    Route::prefix('policy-assignments')->group(function () {

        Route::get('/',
            [LeavePolicyAssignmentController::class, 'list'])
            ->middleware('permission:view leave');

        Route::get('/employee/{company_id}/{employee_id}',
            [LeavePolicyAssignmentController::class, 'listBySpecifications'])
            ->middleware('permission:view leave');

        Route::get('/{id}',
            [LeavePolicyAssignmentController::class, 'single'])
            ->middleware('permission:view leave');

        Route::post('/',
            [LeavePolicyAssignmentController::class, 'store'])
            ->middleware('permission:create leave');

        Route::put('/{id}',
            [LeavePolicyAssignmentController::class, 'update'])
            ->middleware('permission:edit leave');

        Route::delete('/{id}',
            [LeavePolicyAssignmentController::class, 'destroy'])
            ->middleware('permission:delete leave');
    });

    /*
    |--------------------------------------------------------------------------
    | Leave Balances
    |--------------------------------------------------------------------------
    */

    Route::prefix('balances')->group(function () {

        Route::get('/',
            [LeaveBalanceController::class, 'list'])
            ->middleware('permission:view leave balance');

        Route::get('/{id}',
            [LeaveBalanceController::class, 'single'])
            ->middleware('permission:view leave balance');

        Route::post('/',
            [LeaveBalanceController::class, 'store'])
            ->middleware('permission:create leave balance');

        Route::put('/{id}',
            [LeaveBalanceController::class, 'update'])
            ->middleware('permission:edit leave balance');

        Route::delete('/{id}',
            [LeaveBalanceController::class, 'destroy'])
            ->middleware('permission:delete leave balance');
    });

    /*
    |--------------------------------------------------------------------------
    | Leave Requests
    |--------------------------------------------------------------------------
    */

    Route::prefix('requests')->group(function () {

        Route::get('/',
            [LeaveRequestController::class, 'list'])
            ->middleware('permission:view leave');

        Route::get('/{id}',
            [LeaveRequestController::class, 'single'])
            ->middleware('permission:view leave');

        Route::post('/',
            [LeaveRequestController::class, 'store'])
            ->middleware('permission:create leave');

        Route::put('/{id}',
            [LeaveRequestController::class, 'update'])
            ->middleware('permission:edit leave');

        Route::delete('/{id}',
            [LeaveRequestController::class, 'destroy'])
            ->middleware('permission:delete leave');
    });

    /*
    |--------------------------------------------------------------------------
    | Leave Approvals
    |--------------------------------------------------------------------------
    */

    Route::prefix('approvals')->group(function () {

        Route::get('/',
            [LeaveApprovalController::class, 'list'])
            ->middleware('permission:view leave');

        Route::get('/{id}',
            [LeaveApprovalController::class, 'single'])
            ->middleware('permission:view leave');

        Route::put('/{id}/status',
            [LeaveApprovalController::class, 'updateStatus'])
            ->middleware('permission:approve leave');
    });

    /*
    |--------------------------------------------------------------------------
    | Leave Approval Hierarchies
    |--------------------------------------------------------------------------
    */

    Route::prefix('approval-hierarchies')->group(function () {

        Route::get('/',
            [LeaveApprovalHierarchyController::class, 'list'])
            ->middleware('permission:view leave approval hierarchy');

        Route::get('/policy/{company_id}/{policy_id}',
            [LeaveApprovalHierarchyController::class, 'listBySpecifications'])
            ->middleware('permission:view leave approval hierarchy');

        Route::get('/{id}',
            [LeaveApprovalHierarchyController::class, 'single'])
            ->middleware('permission:view leave approval hierarchy');

        Route::post('/',
            [LeaveApprovalHierarchyController::class, 'store'])
            ->middleware('permission:create leave approval hierarchy');

        Route::put('/{id}',
            [LeaveApprovalHierarchyController::class, 'update'])
            ->middleware('permission:edit leave approval hierarchy');

        Route::delete('/{id}',
            [LeaveApprovalHierarchyController::class, 'destroy'])
            ->middleware('permission:delete leave approval hierarchy');
    });

});