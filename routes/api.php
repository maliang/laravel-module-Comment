<?php

use Illuminate\Support\Facades\Route;
use Modules\Comment\Http\Controllers\CommentController;
use Modules\Comment\Http\Controllers\Admin\CommentController as AdminCommentController;

Route::prefix('api/comments')->group(function () {
    Route::get('/', [CommentController::class, 'index']);
    Route::post('/', [CommentController::class, 'store']);
    Route::delete('{id}', [CommentController::class, 'destroy']);
    Route::post('{id}/like', [CommentController::class, 'like']);
});

/*
|--------------------------------------------------------------------------
| 后台管理 API 路由
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/comment')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('comments', AdminCommentController::class)->parameters(['comments' => 'id'])->except(['create', 'edit']);
});
