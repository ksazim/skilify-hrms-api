<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AnnouncementController;

Route::get('/', [AnnouncementController::class, 'list']);
Route::get('/list', [AnnouncementController::class, 'announcements']);
Route::get('/{id}', [AnnouncementController::class, 'single']);
Route::post('/', [AnnouncementController::class, 'store']);
Route::put('/{id}', [AnnouncementController::class, 'update']);
Route::delete('/{id}', [AnnouncementController::class, 'destroy']);