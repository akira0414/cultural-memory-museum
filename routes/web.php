<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountRecoveryController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ModerationController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', [CollectionController::class, 'home'])->name('home');

// Collection routes
Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
Route::get('/collections/{id}', [CollectionController::class, 'show'])->whereNumber('id')->name('collections.show');

// Static pages
Route::view('/about', 'about')->name('about');

// Authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
    Route::get('/forgot-password', [AccountRecoveryController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AccountRecoveryController::class, 'sendReset'])->middleware('throttle:password-email')->name('password.email');
    Route::get('/reset-password/{token}', [AccountRecoveryController::class, 'resetForm'])->middleware('throttle:password-form')->name('password.reset');
    Route::post('/reset-password', [AccountRecoveryController::class, 'reset'])->middleware('throttle:password-update')->name('password.update');
});

// Media preview route
Route::get('/media/{media}/preview', [MediaController::class, 'preview'])->name('media.preview');

// Authenticated routes
Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', [AccountRecoveryController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AccountRecoveryController::class, 'verify'])->middleware(['signed', 'throttle:verification-link'])->name('verification.verify');
    Route::post('/email/verification-notification', [AccountRecoveryController::class, 'resend'])->middleware('throttle:verification-send')->name('verification.send');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/member', [MemberController::class, 'index'])->name('member');
    Route::middleware('verified')->group(function (): void {
        Route::get('/upload', [MemberController::class, 'create'])->name('upload');
        Route::post('/upload', [MemberController::class, 'store'])->middleware('throttle:upload')->name('upload.store');
        Route::get('/member/collections/{item}/edit', [MemberController::class, 'edit'])->name('member.edit');
        Route::patch('/member/collections/{item}', [MemberController::class, 'update'])->name('member.update');
        Route::get('/media/{media}/download', [MediaController::class, 'download'])->name('media.download');
        Route::get('/admin', [ModerationController::class, 'index'])->name('admin');
        Route::post('/admin/{item}/review', [ModerationController::class, 'review'])->name('admin.review');
    });
});
