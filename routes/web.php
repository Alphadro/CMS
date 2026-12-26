<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'application' => 'AFPedia CMS']));

Route::view('/', 'welcome')->name('home');
foreach (['pages' => 'public.pages', 'applications' => 'public.applications', 'audio-video' => 'public.audio-video'] as $section => $name) {
    Route::get("/{$section}/{slug?}", fn (PublicPageController $c, ?string $slug = null) => $c->content($section, $slug))->name($name);
}
Route::view('/contact', 'public.contact')->name('public.contact');
Route::get('/sitemap.xml', [PublicPageController::class, 'sitemap']);
Route::get('/robots.txt', [PublicPageController::class, 'robots']);
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active', 'can:ContentEditors'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/{module}', [AdminDashboardController::class, 'module'])->name('module');
});
