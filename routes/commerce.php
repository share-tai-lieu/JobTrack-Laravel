<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingController;
use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::get('/orders', [BillingController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [BillingController::class, 'show'])->whereUuid('order')->name('orders.show');
    if (app()->environment('local', 'testing')) {
        Route::post('/orders', [BillingController::class, 'store'])->middleware(['verified', 'throttle:10,1'])->name('orders.store');
        Route::post('/orders/{order}/cancel', [BillingController::class, 'cancel'])->whereUuid('order')->name('orders.cancel');
        Route::post('/orders/{order}/simulate', [BillingController::class, 'simulate'])->whereUuid('order')->middleware(['verified', 'throttle:10,1'])->name('orders.simulate');
    }
    Route::prefix('admin')->middleware(AdminOnly::class)->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        Route::get('/audits', [AdminController::class, 'audits'])->name('audits');
        foreach (['role', 'status'] as $field) {
            Route::patch('/users/{user}/'.$field, [AdminController::class, 'update'])->whereUuid('user')->defaults('field', $field)->name($field);
        }
        if (app()->environment('local', 'testing')) {
            Route::post('/orders/{order}/review', [AdminController::class, 'review'])->whereUuid('order')->name('review');
        }
    });
});
