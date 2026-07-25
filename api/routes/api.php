<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Middleware\EnsureWorkspaceMember;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
    Route::put('/user', [AuthController::class, 'updateProfile']);

    Route::get('/workspaces', [WorkspaceController::class, 'index']);
    Route::post('/workspaces', [WorkspaceController::class, 'store']);
    Route::post('/workspaces/{workspace}/switch', [WorkspaceController::class, 'switch']);
    Route::post('/invitations/accept', [WorkspaceController::class, 'acceptInvite']);

    Route::middleware(EnsureWorkspaceMember::class)->group(function () {
        Route::get('/dashboard', DashboardController::class);
        Route::get('/workspace', [WorkspaceController::class, 'current']);
        Route::get('/workspace/members', [WorkspaceController::class, 'members']);
        Route::get('/workspace/invitations', [WorkspaceController::class, 'invitations']);
        Route::post('/workspace/invitations', [WorkspaceController::class, 'invite']);

        Route::apiResource('projects', ProjectController::class);
        Route::get('/projects/{project}/board', [TaskController::class, 'board']);

        Route::get('/tasks', [TaskController::class, 'index']);
        Route::post('/tasks', [TaskController::class, 'store']);
        Route::get('/tasks/{task}', [TaskController::class, 'show']);
        Route::put('/tasks/{task}', [TaskController::class, 'update']);
        Route::post('/tasks/{task}/move', [TaskController::class, 'move']);
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);
        Route::post('/tasks/{task}/comments', [TaskController::class, 'addComment']);
        Route::post('/tasks/{task}/attachments', [TaskController::class, 'addAttachment']);
    });
});
