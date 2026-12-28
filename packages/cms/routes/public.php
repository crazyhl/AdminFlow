<?php

use AdminFlow\CMS\Http\Controllers\FeedController;
use AdminFlow\CMS\Http\Controllers\FrontendController;
use AdminFlow\CMS\Http\Controllers\PublicCommentController;
use AdminFlow\CMS\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(static function (): void {
    Route::get('archive', [FrontendController::class, 'archive'])->name('cms.archive');
    Route::get('categories/{term:slug}', [FrontendController::class, 'category'])->name('cms.categories.show');
    Route::get('tags/{term:slug}', [FrontendController::class, 'tag'])->name('cms.tags.show');
    Route::get('posts/{post:slug}', [FrontendController::class, 'post'])->name('cms.posts.show');
    Route::get('pages/{post:slug}', [FrontendController::class, 'page'])->name('cms.pages.show');
    Route::get('rss.xml', FeedController::class)->name('cms.feed');
    Route::get('sitemap.xml', SitemapController::class)->name('cms.sitemap');

    Route::get('posts/{post:slug}/comments', [PublicCommentController::class, 'index'])->middleware(
        \AdminFlow\Core\Http\Middleware\NoIndex::class,
    )->name('cms.comments.index');
    Route::get('posts/{post:slug}/comments/{parent}/replies', [PublicCommentController::class, 'replies'])
        ->whereNumber('parent')
        ->middleware(\AdminFlow\Core\Http\Middleware\NoIndex::class)
        ->name('cms.comments.replies');
    Route::post('posts/{post:slug}/comments', [PublicCommentController::class, 'store'])
        ->middleware(\AdminFlow\Core\Http\Middleware\NoIndex::class)
        ->name('cms.comments.store');
});
