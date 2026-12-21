<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'application' => 'AFPedia CMS']));

Route::view('/', 'welcome')->name('home');
Route::view('/pages/{slug?}', 'public.content')->name('public.pages');
Route::view('/applications/{slug?}', 'public.content')->name('public.applications');
Route::view('/audio-video/{slug?}', 'public.content')->name('public.audio-video');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active', 'can:ContentEditors'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/{module}', [AdminDashboardController::class, 'module'])->name('module');
});
