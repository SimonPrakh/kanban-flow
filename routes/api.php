<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\LabelController;
use App\Http\Controllers\Api\SubtaskController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Публичные маршруты аутентификации
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// Защищённые маршруты
Route::middleware('auth:sanctum')->group(function () {

    // Аутентификация
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('user', [AuthController::class, 'user']);
    });

    // Доски
    Route::apiResource('boards', BoardController::class);
    Route::prefix('boards/{board}')->group(function () {
        Route::post('members', [BoardController::class, 'addMember']);
        Route::delete('members/{user}', [BoardController::class, 'removeMember']);
    });

    // Задачи
    Route::apiResource('tasks', TaskController::class);
    Route::prefix('tasks/{task}')->group(function () {
        Route::post('complete', [TaskController::class, 'complete']);
        Route::post('reopen', [TaskController::class, 'reopen']);
    });

    // Подзадачи
    Route::apiResource('subtasks', SubtaskController::class);
    Route::post('subtasks/{subtask}/toggle', [SubtaskController::class, 'toggle']);
    Route::post('subtasks/reorder', [SubtaskController::class, 'reorder']);

    // Комментарии
    Route::apiResource('comments', CommentController::class);
    Route::get('comments/{comment}/replies', [CommentController::class, 'replies']);

    // Метки
    Route::apiResource('labels', LabelController::class);
});
