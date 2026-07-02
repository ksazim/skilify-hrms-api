<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\RolePermissionController;
use App\Http\Controllers\Api\User\UserController;
use App\Http\Controllers\Api\SetupController;
use App\Http\Controllers\Api\DashboardController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| PROTECTED SYSTEM ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'role:Super Administrator'
])->get('/create-storage-link', function (Request $request) {

    Artisan::call('storage:link');

    return response()->json([
        'message' => 'Storage link created successfully'
    ]);
});

/*
|--------------------------------------------------------------------------
| AUTH USER ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('user')
    ->middleware('auth:sanctum')
    ->group(function () {

        Route::get('/',
            [AuthController::class, 'user']);

        Route::post('/change-password',
            [AuthController::class, 'changePassword']);

        Route::post('/update',
            [AuthController::class, 'updateUser']);
    });

Route::middleware('auth:sanctum')->get('/user', function () {
    $user = auth()->user();

    return response()->json([
        'user' => $user,
        'roles' => $user->getRoleNames()->values(),
        'permissions' => $user->getAllPermissions()->pluck('name')->values(),
    ]);
});

/*
|--------------------------------------------------------------------------
| USER MANAGEMENT
|--------------------------------------------------------------------------
*/

Route::prefix('users')
    ->middleware(['auth:sanctum'])
    ->group(function () {

        Route::get('/',
            [UserController::class, 'list'])
            ->middleware('permission:view user');

        Route::get('/{id}',
            [UserController::class, 'single'])
            ->middleware('permission:view user');

        Route::post('/',
            [UserController::class, 'store'])
            ->middleware('permission:create user');

        Route::put('/{id}',
            [UserController::class, 'update'])
            ->middleware('permission:edit user');

        Route::delete('/{id}',
            [UserController::class, 'destroy'])
            ->middleware('permission:delete user');
    });

/*
|--------------------------------------------------------------------------
| SETTINGS
|--------------------------------------------------------------------------
*/

Route::prefix('admin/user')->middleware(['auth:sanctum'])->group(function () {
    Route::get('/', [AuthController::class, 'user']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/update', [AuthController::class, 'updateUser']);
});

Route::prefix('admin/dashboard')->group(function () {
    Route::get('/stats', [DashboardController::class, 'stats']);
    Route::get('/latest-orders', [DashboardController::class, 'latestOrders']);
    Route::get('/best-sellers', [DashboardController::class, 'bestSellers']);
});

Route::prefix('settings')
    ->middleware(['auth:sanctum'])
    ->group(function () {

        Route::get('/',
            [SetupController::class, 'show'])
            ->middleware('permission:view settings');

        Route::post('/update',
            [SetupController::class, 'store'])
            ->middleware('permission:edit settings');
    });

/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/

Route::post('/logout',
    [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| ADMIN ROLE & PERMISSION
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->middleware(['auth:sanctum'])
    ->group(function () {

        Route::apiResource('roles', RolePermissionController::class)
            ->middleware([
                'index' => 'permission:view role',
                'show' => 'permission:view role',
                'store' => 'permission:create role',
                'update' => 'permission:edit role',
                'destroy' => 'permission:delete role',
            ]);

        Route::post(
            'roles/{id}/permissions',
            [RolePermissionController::class, 'syncPermissions']
        )->middleware('permission:edit role');

        Route::get(
            'permissions',
            [RolePermissionController::class, 'allPermissions']
        )->middleware('permission:view permission');

        Route::post(
            'permissions/seed',
            [RolePermissionController::class, 'seedPermissions']
        )->middleware('role:Super Administrator');
    });

/*
|--------------------------------------------------------------------------
| INCLUDE MODULE ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('system')->group(function () {
    require __DIR__ . '/system.php';
});

Route::prefix('/')->group(function () {
    require __DIR__ . '/company.php';
});

Route::prefix('/')->group(function () {
    require __DIR__ . '/employee.php';
});

Route::prefix('attendance')->group(function () {
    require __DIR__ . '/attendance.php';
});

Route::prefix('leave')->group(function () {
    require __DIR__ . '/leave.php';
});

Route::prefix('payroll')->group(function () {
    require __DIR__ . '/payroll.php';
});

Route::prefix('projects')->group(function () {
    require __DIR__ . '/project.php';
});

Route::prefix('notices')->group(function () {
    require __DIR__ . '/announcement.php';
});