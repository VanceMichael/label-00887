<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FriendRequestController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\OperationLogController;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('jwt.auth');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('jwt.auth');
    Route::get('me', [AuthController::class, 'me'])->middleware('jwt.auth');
});

Route::middleware(['jwt.auth', 'operation.log'])->group(function () {
    Route::prefix('user')->group(function () {
        Route::post('profile', [UserController::class, 'updateProfile']);
        Route::put('status', [UserController::class, 'updateStatus']);
    });

    Route::prefix('users')->group(function () {
        Route::get('search', [UserController::class, 'search']);
        Route::get('{id}', [UserController::class, 'show']);
    });

    Route::prefix('contacts')->group(function () {
        Route::get('/', [ContactController::class, 'index']);
        Route::delete('{id}', [ContactController::class, 'destroy']);
    });

    Route::prefix('friend-requests')->group(function () {
        Route::get('/', [FriendRequestController::class, 'index']);
        Route::post('/', [FriendRequestController::class, 'store']);
        Route::put('{id}/accept', [FriendRequestController::class, 'accept']);
        Route::put('{id}/reject', [FriendRequestController::class, 'reject']);
    });

    Route::prefix('conversations')->group(function () {
        Route::get('/', [ConversationController::class, 'index']);
        Route::post('/', [ConversationController::class, 'store']);
        Route::get('{id}', [ConversationController::class, 'show']);
    });

    Route::prefix('groups')->group(function () {
        Route::get('search', [GroupController::class, 'search']);
        Route::get('requests', [GroupController::class, 'requests']);
        Route::post('/', [GroupController::class, 'store']);
        Route::put('{id}', [GroupController::class, 'update']);
        Route::post('{id}/join', [GroupController::class, 'join']);
        Route::post('{id}/members', [GroupController::class, 'addMembers']);
        Route::delete('{id}/members/{userId}', [GroupController::class, 'removeMember']);
        Route::post('{id}/leave', [GroupController::class, 'leave']);
        Route::get('{id}/members', [GroupController::class, 'members']);
        Route::delete('{id}', [GroupController::class, 'dissolve']);
        Route::put('requests/{requestId}/accept', [GroupController::class, 'acceptRequest']);
        Route::put('requests/{requestId}/reject', [GroupController::class, 'rejectRequest']);
    });

    Route::prefix('messages')->group(function () {
        Route::get('/', function () {
            return response()->json([
                'success' => false,
                'message' => '请使用 /api/messages/conversation/{conversationId} 获取消息',
                'code' => 'INVALID_ENDPOINT'
            ], 400);
        });
        Route::get('conversation/{conversationId}', [MessageController::class, 'index']);
        Route::post('/', [MessageController::class, 'store']);
        Route::put('{id}/read', [MessageController::class, 'markAsRead']);
        Route::get('search', [MessageController::class, 'search']);
    });
});

Route::prefix('admin')->middleware(['jwt.auth', 'admin', 'operation.log'])->group(function () {
    Route::get('dashboard', [AdminUserController::class, 'dashboard']);

    Route::prefix('users')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::get('{id}', [AdminUserController::class, 'show']);
        Route::put('{id}/disable', [AdminUserController::class, 'disable']);
        Route::put('{id}/enable', [AdminUserController::class, 'enable']);
    });

    Route::prefix('logs')->group(function () {
        Route::get('/', [OperationLogController::class, 'index']);
        Route::get('export', [OperationLogController::class, 'export']);
        Route::delete('{id}', [OperationLogController::class, 'destroy']);
        Route::post('batch-delete', [OperationLogController::class, 'batchDestroy']);
        Route::post('clear', [OperationLogController::class, 'clear']);
    });
});
