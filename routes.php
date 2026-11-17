<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use PixelVault\Publishing\Controllers\Account;
use PixelVault\Publishing\Controllers\ImageApi;
use PixelVault\Publishing\Middleware\ApiMember;
use PixelVault\Publishing\Middleware\ApiResponse;
use PixelVault\Publishing\Middleware\AccountAccess;

Route::middleware(['web', ValidateCsrfToken::class])->prefix('account')->name('pixelvault.')->group(function () {
    Route::middleware(AccountAccess::class . ':guest')->group(function () {
        Route::get('register', [Account::class, 'registrationForm'])->name('register');
        Route::post('register', [Account::class, 'register'])->middleware('throttle:10,1')->name('register.store');
        Route::get('login', [Account::class, 'loginForm'])->name('login');
        Route::post('login', [Account::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    });

    Route::middleware(AccountAccess::class . ':member')->group(function () {
        Route::get('profile', [Account::class, 'profile'])->name('profile');
        Route::post('profile', [Account::class, 'updateProfile'])->name('profile.update');
        Route::post('logout', [Account::class, 'logout'])->name('logout');
    });
});


Route::middleware([ApiResponse::class, 'web', ValidateCsrfToken::class])
    ->prefix('api/v1')->name('pixelvault.api.')->group(function () {
        Route::get('images', [ImageApi::class, 'latest'])->name('images.index');
        Route::get('images/{image}', [ImageApi::class, 'show'])->whereNumber('image')->name('images.show');
        Route::get('images/{image}/file', [ImageApi::class, 'file'])->whereNumber('image')->name('images.file');
        Route::get('members/{member}/images', [ImageApi::class, 'byMember'])->whereNumber('member')->name('members.images');
        Route::middleware(ApiMember::class)->group(function () {
            Route::get('me', [ImageApi::class, 'me'])->name('me');
            Route::get('me/images', [ImageApi::class, 'mine'])->name('me.images');
            Route::get('me/images/{image}', [ImageApi::class, 'showMine'])->whereNumber('image')->name('me.images.show');
            Route::get('me/images/{image}/file', [ImageApi::class, 'myFile'])->whereNumber('image')->name('me.images.file');
            Route::post('upload-token', [ImageApi::class, 'uploadToken'])->middleware('throttle:30,1')->name('upload-token');
            Route::post('images', [ImageApi::class, 'store'])->middleware('throttle:20,1')->name('images.store');
            Route::match(['put', 'patch'], 'images/{image}', [ImageApi::class, 'update'])->whereNumber('image')->name('images.update');
            Route::delete('images/{image}', [ImageApi::class, 'destroy'])->whereNumber('image')->name('images.destroy');
        });
        Route::any('{unmatched?}', [ImageApi::class, 'unmatched'])
            ->where('unmatched', '.*')->name('unmatched');
    });
