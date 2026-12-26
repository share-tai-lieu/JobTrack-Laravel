<?php

use App\Http\Controllers\GoalController;
use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

Route::prefix('applications/import')->name('applications.import.')->group(function () {
    Route::view('/', 'applications.import')->name('index');
    Route::post('preview', [ImportController::class, 'preview'])->middleware('throttle:12,1')->name('preview');
    Route::post('confirm', [ImportController::class, 'confirm'])->middleware('throttle:12,1')->name('confirm');
});
Route::put('/goals', [GoalController::class, 'update'])->name('goals.update');
