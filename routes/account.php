<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DataRequestController;
use App\Http\Controllers\GoogleController;
use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

Route::get('/auth/google', [GoogleController::class, 'start'])->middleware(['guest', 'throttle:10,1'])->name('google.start');
Route::post('/account/google', [GoogleController::class, 'start'])->middleware(['auth', ActiveAccount::class, 'throttle:5,1'])->name('google.link');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:10,1');
foreach (['help', 'pricing', 'privacy', 'terms'] as $page) {
    Route::view('/'.$page, 'pages.'.$page)->name($page);
}

Route::middleware('guest')->group(function () {
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::view('/verify-email', 'auth.verify-email')->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:5,1')->name('account.password');
    Route::get('/data-requests', [DataRequestController::class, 'index'])->name('data.index');
    Route::post('/data-requests', [DataRequestController::class, 'store'])->middleware(['verified', 'throttle:5,1'])->name('data.store');
    Route::get('/data-requests/{id}/download', [DataRequestController::class, 'download'])->whereUuid('id')->middleware('verified')->name('data.download');
    Route::middleware(AdminOnly::class)->group(function () {
        Route::get('/admin/data-requests', [DataRequestController::class, 'admin'])->name('admin.data.index');
        Route::patch('/admin/data-requests/{id}', [DataRequestController::class, 'resolve'])->whereUuid('id')->name('admin.data.resolve');
    });
});
