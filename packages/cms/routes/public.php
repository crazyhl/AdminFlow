<?php

use AdminFlow\CMS\Http\Controllers\PublicCommentController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(static function (): void {
    Route::get('posts/{post:slug}/comments', [PublicCommentController::class, 'index'])->name('cms.comments.index');
    Route::post('posts/{post:slug}/comments', [PublicCommentController::class, 'store'])->name('cms.comments.store');
});
