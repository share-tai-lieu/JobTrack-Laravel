<?php

namespace App\Providers;

use App\Services\Tracking;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $owner = request()->user();
            $dashboard = request()->routeIs('dashboard') ? $view->getData() : [];
            $view->with('applicationCount', $dashboard['total'] ?? $owner->applications()->count())
                ->with('interviewCount', $dashboard['upcomingCount'] ?? Tracking::interviews($owner)
                    ->where('status', 'Scheduled')->where('starts_at', '>=', now())->count());
        });
    }
}
