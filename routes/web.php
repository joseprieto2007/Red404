<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PostController::class, 'index'])->name('home');
Route::get('/posts/{post}', [PostController::class, 'show'])->whereNumber('post')->name('posts.show');
Route::get('/media/{media}', [MediaController::class, 'show'])->whereUuid('media')->name('media.show');
Route::get('/users/{user:username}', ProfileController::class)->name('users.show');
Route::get('/users/{user:username}/avatar', [ProfileController::class, 'avatar'])->name('users.avatar');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.form', ['mode' => 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::view('/register', 'auth.form', ['mode' => 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::view('/forgot-password', 'auth.form', ['mode' => 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::view('/reset-password/{token}', 'auth.form', ['mode' => 'reset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/email/verify', 'auth.verify')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::view('/confirm-password', 'auth.form', ['mode' => 'confirm'])->name('password.confirm');
    Route::post('/confirm-password', [AuthController::class, 'confirm'])->middleware('throttle:5,1');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/account/profile', [AccountController::class, 'update'])->middleware('throttle:15,1')->name('account.profile');
    Route::middleware('throttle:6,1')->group(function (): void {
        Route::patch('/account/email', [AccountController::class, 'email'])->name('account.email');
        Route::patch('/account/password', [AccountController::class, 'password'])->name('account.password');
        Route::delete('/account/sessions', [AccountController::class, 'endOtherSessions'])->name('account.sessions');
        Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
    });
});

Route::middleware(['auth', 'verified', 'active'])->group(function (): void {
    Route::resource('posts', PostController::class)->except(['index', 'show'])->middleware('throttle:30,1');
    Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:30,1')->name('media.store');
    Route::post('/editor/preview', [MediaController::class, 'preview'])->middleware('throttle:40,1')->name('editor.preview');
});
