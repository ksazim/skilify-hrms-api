<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SystemController;

Route::get('/roles', [SystemController::class, 'roles']);
Route::get('/companies', [SystemController::class, 'companies']);
Route::get('/branches/{company_id}', [SystemController::class, 'branches']);
Route::get('/positions/{company_id}', [SystemController::class, 'positions']);
Route::get('/departments/{company_id}/{branches}', [SystemController::class, 'departments']);
Route::get('/leave-policies/{company_id}', [SystemController::class, 'leavePolicies']);
Route::get('/leave-policies', [SystemController::class, 'leavePoliciesByEmployee'])->middleware('auth:sanctum');
Route::get('/employee-list/{companyId}', [SystemController::class, 'employeeByCompany']);