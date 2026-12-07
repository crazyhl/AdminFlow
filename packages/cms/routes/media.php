<?php

use AdminFlow\CMS\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('media/{image}', [MediaController::class, 'original'])->whereUuid('image')->name('cms.media.original');
Route::get('media/{image}/thumbnail', [MediaController::class, 'thumbnail'])->whereUuid('image')->name(
    'cms.media.thumbnail',
);
