<?php

use AdminFlow\CMS\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('media/{image}.{extension}', [MediaController::class, 'original'])
    ->whereUuid('image')
    ->where('extension', 'jpe?g|png|webp')
    ->name('cms.media.original');
Route::get('media/{image}/thumbnail.{extension}', [MediaController::class, 'thumbnail'])
    ->whereUuid('image')
    ->where('extension', 'webp')
    ->name('cms.media.thumbnail');

// 旧的无扩展名 URL 永久跳转到带扩展名的新 URL。
Route::get('media/{image}', [MediaController::class, 'legacyOriginal'])
    ->whereUuid('image')
    ->name('cms.media.original.legacy');
Route::get('media/{image}/thumbnail', [MediaController::class, 'legacyThumbnail'])
    ->whereUuid('image')
    ->name('cms.media.thumbnail.legacy');
