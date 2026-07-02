<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Project\ProjectController;
use App\Http\Controllers\Api\Project\ProjectTaskController;
use App\Http\Controllers\Api\Project\ProjectContributorController;
use App\Http\Controllers\Api\Project\ProjectContributorTaskController;

Route::middleware(['auth:sanctum'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Projects
    |--------------------------------------------------------------------------
    */

    Route::get('/{companyId}',
        [ProjectController::class, 'index'])
        ->middleware('permission:view project');

    Route::post('/',
        [ProjectController::class, 'store'])
        ->middleware('permission:create project');

    Route::get('/{id}',
        [ProjectController::class, 'show'])
        ->middleware('permission:view project');

    Route::put('/{id}',
        [ProjectController::class, 'update'])
        ->middleware('permission:edit project');

    Route::delete('/{id}',
        [ProjectController::class, 'destroy'])
        ->middleware('permission:delete project');

    /*
    |--------------------------------------------------------------------------
    | Project Tasks
    |--------------------------------------------------------------------------
    */

    Route::prefix('tasks')->group(function () {

        Route::get('/{projectId}',
            [ProjectTaskController::class, 'index'])
            ->middleware('permission:view project task');

        Route::post('/',
            [ProjectTaskController::class, 'store'])
            ->middleware('permission:create project task');

        Route::put('/{id}',
            [ProjectTaskController::class, 'update'])
            ->middleware('permission:edit project task');

        Route::delete('/{id}',
            [ProjectTaskController::class, 'destroy'])
            ->middleware('permission:delete project task');
    });

    /*
    |--------------------------------------------------------------------------
    | Project Contributors
    |--------------------------------------------------------------------------
    */

    Route::prefix('contributors')->group(function () {
        // ✅ Static routes MUST come before dynamic {param} routes
        Route::get('/my-projects',
            [ProjectContributorController::class, 'myProjects'])
            ->middleware('auth:sanctum');

        Route::get('/{projectId}',
            [ProjectContributorController::class, 'index'])
            ->middleware('permission:view project contributor');

        Route::post('/',
            [ProjectContributorController::class, 'store'])
            ->middleware('permission:create project contributor');

        Route::put('/{id}',
            [ProjectContributorController::class, 'update'])
            ->middleware('permission:edit project contributor');

        Route::delete('/{id}',
            [ProjectContributorController::class, 'destroy'])
            ->middleware('permission:delete project contributor');
    });

    /*
    |--------------------------------------------------------------------------
    | Contributor Tasks
    |--------------------------------------------------------------------------
    */

    Route::prefix('contributor-tasks')->group(function () {

        Route::get('/{projectId}/{contributorId}',
            [ProjectContributorTaskController::class, 'index'])
            ->middleware('permission:view project task');

        Route::post('/',
            [ProjectContributorTaskController::class, 'store'])
            ->middleware('permission:create project task');

        Route::get('/{id}',
            [ProjectContributorTaskController::class, 'show'])
            ->middleware('permission:view project task');

        Route::put('/{id}',
            [ProjectContributorTaskController::class, 'update'])
            ->middleware('permission:edit project task');

        Route::delete('/{id}',
            [ProjectContributorTaskController::class, 'destroy'])
            ->middleware('permission:delete project task');
    });

});