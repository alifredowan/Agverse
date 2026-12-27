<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CmsController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/api/cms', [CmsController::class, 'content']);
Route::get('/cms-media/{name}', [CmsController::class, 'file'])->where('name', '[A-Za-z0-9]+\.(?:jpg|jpeg|png|webp|gif|avif|mp4)');

Route::prefix('admin')->group(function () {
    Route::view('/login', 'cms.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/two-factor', [AuthController::class, 'challenge']);
    Route::post('/two-factor', [AuthController::class, 'verify'])->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::redirect('/', '/admin/media');
        Route::get('/media', [CmsController::class, 'index']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/entries', [CmsController::class, 'save']);
        Route::get('/entries/{entry}/revisions', [CmsController::class, 'revisions'])->whereNumber('entry');
        Route::post('/entries/{entry}/revisions/{revision}/restore', [CmsController::class, 'restoreRevision'])->whereNumber(['entry', 'revision']);
        Route::post('/upload', [CmsController::class, 'upload'])->middleware('throttle:20,1');
        Route::get('/preview', [CmsController::class, 'content'])->name('cms.preview');

        Route::prefix('account')->middleware('throttle:10,1')->group(function () {
            Route::post('/password', [AccountController::class, 'password']);
            Route::post('/two-factor', [AccountController::class, 'beginTwoFactor']);
            Route::post('/two-factor/confirm', [AccountController::class, 'confirmTwoFactor']);
            Route::post('/two-factor/disable', [AccountController::class, 'disableTwoFactor']);
        });

        Route::middleware('can:admin')->group(function () {
            Route::post('/media/delete', [CmsController::class, 'deleteMedia']);
            Route::post('/leads/{kind}/{id}', [CmsController::class, 'updateLead'])->whereIn('kind', ['audits', 'messages'])->whereNumber('id');
            Route::get('/leads/{kind}.csv', [CmsController::class, 'exportLeads'])->whereIn('kind', ['audits', 'messages']);
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::post('/users/{user}/role', [UserController::class, 'role'])->whereNumber('user');
            Route::post('/users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->whereNumber('user');
            Route::post('/users/{user}/delete', [UserController::class, 'destroy'])->whereNumber('user');
        });
    });
});

Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::fallback([SeoController::class, 'page']);
