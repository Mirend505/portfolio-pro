<?php

use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\ContentController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProjectController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');

Route::get('/', function () {
    return redirect()->route('public.home', ['locale' => config('app.locale', 'fr')]);
});

Route::pattern('locale', 'fr|en');

Route::middleware('locale')->prefix('{locale}')->group(function (): void {
    Route::get('/', HomeController::class)->name('public.home');
    Route::get('/a-propos', [ContentController::class, 'about'])->name('public.about');
    Route::get('/competences', [ContentController::class, 'skills'])->name('public.skills');
    Route::get('/projets', [ProjectController::class, 'index'])->name('public.projects.index');
    Route::get('/projets/{project}', [ProjectController::class, 'show'])->name('public.projects.show');
    Route::get('/services', [ContentController::class, 'services'])->name('public.services');
    Route::get('/galerie', [ContentController::class, 'graphics'])->name('public.graphics');
    Route::get('/actualites', [ArticleController::class, 'index'])->name('public.news.index');
    Route::get('/actualites/{article}', [ArticleController::class, 'show'])->name('public.news.show');
    Route::get('/contact', [ContentController::class, 'contact'])->name('public.contact');
    Route::post('/contact', [ContentController::class, 'storeContact'])
        ->middleware('throttle:contact')
        ->name('public.contact.store');
    Route::get('/mentions-legales', [ContentController::class, 'legal'])->name('public.legal');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'createRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'administrator'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/settings', [SiteSettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SiteSettingController::class, 'store'])->name('settings.store');
    Route::put('/settings/{siteSetting}', [SiteSettingController::class, 'update'])->name('settings.update');
    Route::delete('/settings/{siteSetting}', [SiteSettingController::class, 'destroy'])->name('settings.destroy');
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
    Route::get('/messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::patch('/messages/{contactMessage}', [ContactMessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

    Route::prefix('content/{type}')
        ->whereIn('type', ['projects', 'posts', 'services', 'design-works', 'categories', 'skills', 'skill-categories', 'tags'])
        ->controller(AdminContentController::class)
        ->name('content.')
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{content}/edit', 'edit')->whereNumber('content')->name('edit');
            Route::put('/{content}', 'update')->whereNumber('content')->name('update');
            Route::delete('/{content}', 'destroy')->whereNumber('content')->name('destroy');
        });
});
