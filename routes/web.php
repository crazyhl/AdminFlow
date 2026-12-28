<?php

use AdminFlow\CMS\Http\Controllers\FrontendController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FrontendController::class, 'home'])->name('cms.home');

Route::get('robots.txt', static fn() => response(
    "User-agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: " . route('cms.sitemap') . "\n",
    200,
    ['Content-Type' => 'text/plain; charset=UTF-8'],
));
