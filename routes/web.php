<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\OptimizationController;
use App\Http\Controllers\ResumeController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

foreach (['application', 'interview', 'resume', 'version', 'link'] as $parameter) {
    Route::pattern($parameter, '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}');
}
Route::view('/', 'home')->name('home');
Route::middleware('guest')->group(function () {
    foreach (['login', 'register'] as $action) {
        Route::view('/'.$action, 'auth.form', ['register' => $action === 'register'])->name($action);
        Route::post('/'.$action, [AuthController::class, $action])->middleware('throttle:10,1');
    }
});
Route::middleware(['auth', ActiveAccount::class])->group(function () {
    require __DIR__.'/tracking.php';
    Route::post('/applications/{application}/events', [ApplicationController::class, 'correct'])->name('events.correct');
    Route::delete('/calendar/{interview}', [InterviewController::class, 'destroy'])->name('interviews.destroy');
    Route::post('/versions/{version}/duplicate', [ResumeController::class, 'duplicate'])->name('versions.duplicate');
    Route::get('/chat/history', [ChatController::class, 'history'])->name('chat.history');
    Route::delete('/chat/history', [ChatController::class, 'clear'])->name('chat.clear');
    Route::post('/chat', [ChatController::class, 'ask'])->middleware('throttle:20,1')->name('chat.ask');
    Route::post('/optimizations/{draft}/suggest', [OptimizationController::class, 'suggest'])->whereUuid('draft')->middleware('throttle:10,1')->name('optimizations.suggest');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [ApplicationController::class, 'dashboard'])->name('dashboard');
    Route::get('/analytics', [ApplicationController::class, 'analytics'])->name('analytics');
    Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('/optimizations', [JobController::class, 'compare'])->name('optimizations.index');
    Route::get('/optimizations/{draft}', [JobController::class, 'compare'])->whereUuid('draft')->name('optimizations.show');
    Route::post('/optimizations', [OptimizationController::class, 'store'])->name('optimizations.store');
    Route::post('/optimizations/{draft}/apply', [OptimizationController::class, 'apply'])->whereUuid('draft')->name('optimizations.apply');
    Route::get('/compare', [JobController::class, 'compare'])->name('jobs.compare');
    Route::get('/applications/trash', [ApplicationController::class, 'index'])->name('applications.trash');
    Route::post('/applications/{application}/restore', [ApplicationController::class, 'restore'])->name('applications.restore');
    Route::resource('applications', ApplicationController::class);
    Route::get('/calendar', [InterviewController::class, 'index'])->name('calendar');
    Route::post('/calendar', [InterviewController::class, 'save'])->name('interviews.store');
    Route::get('/calendar/{interview}/edit', [InterviewController::class, 'edit'])->name('interviews.edit');
    Route::put('/calendar/{interview}', [InterviewController::class, 'save'])->name('interviews.update');
    Route::get('/calendar/{interview}/ics', [InterviewController::class, 'ics'])->name('interviews.ics');
    Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
    Route::get('/resumes/create', [ResumeController::class, 'create'])->name('resumes.create');
    Route::post('/resumes', [ResumeController::class, 'save'])->name('resumes.store');
    Route::post('/resumes/{resume}/versions', [ResumeController::class, 'save'])->name('versions.store');
    Route::patch('/resumes/{resume}', [ResumeController::class, 'manage'])->name('resumes.manage');
    Route::get('/versions/{version}', [ResumeController::class, 'show'])->name('versions.show');
    Route::get('/versions/{version}/edit', [ResumeController::class, 'edit'])->name('versions.edit');
    Route::post('/applications/{application}/cv-links', [ResumeController::class, 'link'])->name('links.store');
    Route::post('/cv-links/{link}/submit', [ResumeController::class, 'submit'])->name('links.submit');
});

require __DIR__.'/account.php';
require __DIR__.'/commerce.php';
