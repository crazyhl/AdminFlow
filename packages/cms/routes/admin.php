<?php

use AdminFlow\CMS\Http\Controllers\CommentController;
use AdminFlow\CMS\Http\Controllers\ImportController;
use AdminFlow\CMS\Http\Controllers\MediaController;
use AdminFlow\CMS\Http\Controllers\NavigationController;
use AdminFlow\CMS\Http\Controllers\PostController;
use AdminFlow\CMS\Http\Controllers\SiteSettingsController;
use AdminFlow\CMS\Http\Controllers\TaxonomyController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/cms')
    ->middleware(['web', 'admin.auth', \AdminFlow\Core\Http\Middleware\NoIndex::class])
    ->name('admin.cms.')
    ->group(function (): void {
        Route::prefix('media')
            ->name('media.')
            ->group(static function (): void {
                Route::get('/', [MediaController::class, 'index'])->name('index');
                Route::get('/picker', [MediaController::class, 'picker'])->name('picker');
                Route::get('/{image}', [MediaController::class, 'show'])->whereUuid('image')->name('show');
                Route::post('/', [MediaController::class, 'store'])->name('store');
                Route::delete('/{image}', [MediaController::class, 'destroy'])->whereUuid('image')->name('destroy');
            });

        Route::get('taxonomy', [TaxonomyController::class, 'index'])->defaults('kind', 'category')->name(
            'taxonomy.home',
        );

        Route::prefix('imports')
            ->name('imports.')
            ->group(static function (): void {
                Route::get('/', [ImportController::class, 'index'])->name('index');
                Route::get('/create', [ImportController::class, 'create'])->name('create');
                Route::post('/preflight', [ImportController::class, 'preflight'])->name('preflight');
                Route::get('/{batch}/review', [ImportController::class, 'review'])->whereNumber('batch')->name(
                    'review',
                );
                Route::post('/{batch}/apply', [ImportController::class, 'apply'])->whereNumber('batch')->name('apply');
                Route::get('/{batch}', [ImportController::class, 'show'])->whereNumber('batch')->name('show');
            });

        Route::prefix('taxonomy/{kind}')
            ->where(['kind' => 'category|tag'])
            ->name('taxonomy.')
            ->group(static function (): void {
                Route::get('/', [TaxonomyController::class, 'index'])->name('index');
                Route::post('/', [TaxonomyController::class, 'save'])->name('store');
                Route::patch('/{termId}', [TaxonomyController::class, 'save'])->whereNumber('termId')->name('update');
                Route::delete('/{termId}', [TaxonomyController::class, 'destroy'])
                    ->whereNumber('termId')
                    ->name('destroy');
            });

        Route::get('settings', [SiteSettingsController::class, 'edit'])->name('settings.edit');
        Route::patch('settings', [SiteSettingsController::class, 'update'])->name('settings.update');

        Route::prefix('navigation')
            ->name('navigation.')
            ->group(static function (): void {
                Route::get('/', [NavigationController::class, 'index'])->name('index');
                Route::get('/create', [NavigationController::class, 'form'])->name('create');
                Route::get('/{item}/edit', [NavigationController::class, 'form'])->whereNumber('item')->name('edit');
                Route::post('/', [NavigationController::class, 'save'])->name('store');
                Route::patch('/{item}', [NavigationController::class, 'save'])->whereNumber('item')->name('update');
                Route::patch('/{item}/move', [NavigationController::class, 'move'])->whereNumber('item')->name('move');
                Route::patch('/{item}/status', [NavigationController::class, 'status'])
                    ->whereNumber('item')
                    ->name('status');
                Route::delete('/{item}', [NavigationController::class, 'destroy'])
                    ->whereNumber('item')
                    ->name('destroy');
            });

        // 文章与独立页面管理
        Route::prefix('posts')
            ->name('posts.')
            ->group(function (): void {
                Route::get('/', [PostController::class, 'index'])->name('index');
                Route::get('/create', [PostController::class, 'create'])->name('create');
                Route::post('/', [PostController::class, 'store'])->name('store');
                Route::get('/{post}/edit', [PostController::class, 'edit'])->name('edit');
                Route::put('/{post}', [PostController::class, 'update'])->name('update');
                Route::delete('/{post}', [PostController::class, 'destroy'])->name('destroy');
                Route::post('/{post}/toggle-publish', [PostController::class, 'togglePublish'])->name('toggle-publish');
                Route::get('/{post}/preview', [PostController::class, 'preview'])->name('preview');
                Route::post('/preview-render', [PostController::class, 'previewRender'])->name('preview-render');
            });

        Route::prefix('comments')
            ->name('comments.')
            ->group(static function (): void {
                Route::get('/', [CommentController::class, 'index'])->name('index');
                Route::patch('/{comment}/status', [CommentController::class, 'status'])->name('status');
                Route::post('/{comment}/reply', [CommentController::class, 'reply'])->name('reply');
                Route::delete('/{comment}', [CommentController::class, 'destroy'])->name('destroy');
            });
    });
