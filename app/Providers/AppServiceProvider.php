<?php

namespace App\Providers;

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
        // Audit sign-ins.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            \App\Models\ActivityLog::record('login', $e->user->name.' logged in', null, null, $e->user->id);
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($e) {
            if ($e->user) {
                \App\Models\ActivityLog::record('logout', $e->user->name.' logged out', null, null, $e->user->id);
            }
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function ($e) {
            \App\Models\ActivityLog::record('login_failed', 'Failed login for '.($e->credentials['email'] ?? 'unknown'), null, null, $e->user?->id);
        });

        \Illuminate\Support\Facades\View::composer('layouts.navigation', function ($view) {
            $user = auth()->user();
            $view->with('pendingApprovals', $user?->isAdmin() ? \App\Models\Expense::pending()->count() : 0);
        });
    }
}
