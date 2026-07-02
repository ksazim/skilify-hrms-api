<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Company\CompanyController;
use App\Http\Controllers\Api\Company\BranchController;
use App\Http\Controllers\Api\Company\DepartmentController;
use App\Http\Controllers\Api\Company\CompanyRoleController;
use App\Http\Controllers\Api\Company\ShiftController;
use App\Http\Controllers\Api\Company\WeekendController;
use App\Http\Controllers\Api\Company\HolidayController;

Route::middleware(['auth:sanctum'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Companies
    |--------------------------------------------------------------------------
    */

    Route::prefix('companies')->group(function () {

        Route::get('/',
            [CompanyController::class, 'list'])
            ->middleware('permission:view company');

        Route::get('/{id}',
            [CompanyController::class, 'single'])
            ->middleware('permission:view company');

        Route::post('/',
            [CompanyController::class, 'store'])
            ->middleware('permission:create company');

        Route::put('/{id}',
            [CompanyController::class, 'update'])
            ->middleware('permission:edit company');

        Route::delete('/{id}',
            [CompanyController::class, 'destroy'])
            ->middleware('permission:delete company');
    });

    /*
    |--------------------------------------------------------------------------
    | Branches
    |--------------------------------------------------------------------------
    */

    Route::prefix('branches')->group(function () {

        Route::get('/',
            [BranchController::class, 'list'])
            ->middleware('permission:view branch');

        Route::get('/company',
            [BranchController::class, 'listByCompany'])
            ->middleware('permission:view branch');

        Route::get('/{id}',
            [BranchController::class, 'single'])
            ->middleware('permission:view branch');

        Route::post('/',
            [BranchController::class, 'store'])
            ->middleware('permission:create branch');

        Route::put('/{id}',
            [BranchController::class, 'update'])
            ->middleware('permission:edit branch');

        Route::delete('/{id}',
            [BranchController::class, 'destroy'])
            ->middleware('permission:delete branch');
    });

    /*
    |--------------------------------------------------------------------------
    | Company Roles
    |--------------------------------------------------------------------------
    */

    Route::prefix('roles')->group(function () {

        Route::get('/',
            [CompanyRoleController::class, 'list'])
            ->middleware('permission:view role');

        Route::get('/company',
            [CompanyRoleController::class, 'listByCompany'])
            ->middleware('permission:view role');

        Route::get('/{id}',
            [CompanyRoleController::class, 'single'])
            ->middleware('permission:view role');

        Route::post('/',
            [CompanyRoleController::class, 'store'])
            ->middleware('permission:create role');

        Route::put('/{id}',
            [CompanyRoleController::class, 'update'])
            ->middleware('permission:edit role');

        Route::delete('/{id}',
            [CompanyRoleController::class, 'destroy'])
            ->middleware('permission:delete role');
    });

    /*
    |--------------------------------------------------------------------------
    | Departments
    |--------------------------------------------------------------------------
    */

    Route::prefix('departments')->group(function () {

        Route::get('/',
            [DepartmentController::class, 'list'])
            ->middleware('permission:view department');

        Route::get('/specification',
            [DepartmentController::class, 'listBySpecification'])
            ->middleware('permission:view department');

        Route::get('/{id}',
            [DepartmentController::class, 'single'])
            ->middleware('permission:view department');

        Route::post('/',
            [DepartmentController::class, 'store'])
            ->middleware('permission:create department');

        Route::put('/{id}',
            [DepartmentController::class, 'update'])
            ->middleware('permission:edit department');

        Route::delete('/{id}',
            [DepartmentController::class, 'destroy'])
            ->middleware('permission:delete department');
    });

    /*
    |--------------------------------------------------------------------------
    | Shifts
    |--------------------------------------------------------------------------
    */

    Route::prefix('shifts')->group(function () {

        Route::get('/',
            [ShiftController::class, 'list'])
            ->middleware('permission:view shift');

        Route::get('/{id}',
            [ShiftController::class, 'single'])
            ->middleware('permission:view shift');

        Route::post('/store',
            [ShiftController::class, 'store'])
            ->middleware('permission:create shift');

        Route::post('/update/{id}',
            [ShiftController::class, 'update'])
            ->middleware('permission:edit shift');

        Route::delete('/delete/{id}',
            [ShiftController::class, 'destroy'])
            ->middleware('permission:delete shift');
    });

    /*
    |--------------------------------------------------------------------------
    | Weekends
    |--------------------------------------------------------------------------
    */

    Route::prefix('weekends')->group(function () {

        Route::get('/',
            [WeekendController::class, 'list'])
            ->middleware('permission:view weekend');

        Route::post('/store',
            [WeekendController::class, 'store'])
            ->middleware('permission:create weekend');

        Route::delete('/delete/{id}',
            [WeekendController::class, 'destroy'])
            ->middleware('permission:delete weekend');
    });

    /*
    |--------------------------------------------------------------------------
    | Holidays
    |--------------------------------------------------------------------------
    */

    Route::prefix('holidays')->group(function () {

        Route::get('/',
            [HolidayController::class, 'list'])
            ->middleware('permission:view holiday');

        Route::post('/store',
            [HolidayController::class, 'store'])
            ->middleware('permission:create holiday');

        Route::post('/update/{id}',
            [HolidayController::class, 'update'])
            ->middleware('permission:edit holiday');

        Route::delete('/delete/{id}',
            [HolidayController::class, 'destroy'])
            ->middleware('permission:delete holiday');
    });
});