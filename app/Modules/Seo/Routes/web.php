<?php

declare(strict_types=1);

use App\Modules\Seo\Http\Controllers\ApiDocsController;
use App\Modules\Seo\Http\Controllers\RobotsController;
use App\Modules\Seo\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('robots.txt', RobotsController::class)->name('robots');
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('sitemap-{key}.xml', [SitemapController::class, 'show'])->where('key', '[a-z-]+')->name('sitemap.show');
Route::get('api/v1/openapi.yaml', [ApiDocsController::class, 'spec'])->name('api.spec');
