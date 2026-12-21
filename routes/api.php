<?php

use App\Http\Controllers\Api\Admin\ApplicationController;
use App\Http\Controllers\Api\Admin\ApplicationReportController;
use App\Http\Controllers\Api\Admin\AudioVideoContentController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\PageController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Controllers\Api\Admin\MenuController;
use App\Http\Controllers\Api\Admin\SettingController;
use App\Http\Controllers\Api\Public\PublicContentController;
use App\Http\Controllers\Api\Public\PublicSiteDataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/v1/health', fn () => response()->json([
    'status' => 'ok',
    'application' => 'afpedia-cms',
]));

Route::prefix('/v1/public')->middleware('throttle:public-api')->group(function (): void {
    Route::get('menus/{name}/{locale}', [PublicSiteDataController::class, 'menu']);
    Route::get('settings', [PublicSiteDataController::class, 'settings']);
    Route::get('categories', [PublicContentController::class, 'categories']);
    Route::get('pages', [PublicContentController::class, 'pages']);
    Route::get('pages/{slug}', [PublicContentController::class, 'page']);
    Route::get('applications', [PublicContentController::class, 'applications']);
    Route::get('applications/{slug}/content', [PublicContentController::class, 'applicationContent']);
    Route::post('applications/{slug}/views', [PublicContentController::class, 'recordView'])->middleware('throttle:application-views');
    Route::post('applications/{slug}/reports', [PublicContentController::class, 'submitApplicationReport'])->middleware('throttle:5,1');
    Route::get('applications/{slug}', [PublicContentController::class, 'application']);
    Route::get('audio-video', [PublicContentController::class, 'audioVideo']);
    Route::get('audio-video/{slug}', [PublicContentController::class, 'audioVideoItem']);
});

Route::middleware(['auth:sanctum', 'active'])->get('/v1/user', function (Request $request) {
    return response()->json([
        'id' => $request->user()->getKey(),
        'name' => $request->user()->name,
        'email' => $request->user()->email,
    ]);
});

Route::prefix('/v1/admin')->middleware(['auth:sanctum', 'active', 'can:ContentEditors', 'throttle:admin-api'])->group(function (): void {
    Route::patch('audio-video-content/reorder', [AudioVideoContentController::class, 'reorder']);
    Route::put('categories/{id}/contents', [CategoryController::class, 'syncContents']);
    Route::get('categories/{id}/contents', [CategoryController::class, 'contents']);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('audio-video-content', AudioVideoContentController::class);
    Route::apiResource('pages', PageController::class);
    Route::apiResource('applications', ApplicationController::class);
    Route::get('application-reports', [ApplicationReportController::class, 'index']);
    Route::get('application-reports/{id}', [ApplicationReportController::class, 'show']);
    Route::patch('application-reports/{id}', [ApplicationReportController::class, 'update']);
    Route::apiResource('media', MediaController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::apiResource('menus', MenuController::class);
    Route::get('settings', [SettingController::class, 'index']);
    Route::put('settings', [SettingController::class, 'update']);
});
