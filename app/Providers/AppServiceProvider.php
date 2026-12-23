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
        // Dates for display, in the current language: $date->localFormat('d M Y').
        // Bangla uses full month names, its short forms are hard to read.
        \Illuminate\Support\Carbon::macro('localFormat', function (string $format): string {
            /** @var \Illuminate\Support\Carbon $this */
            return app()->getLocale() === 'bn'
                ? num($this->copy()->locale('bn')->translatedFormat(strtr($format, ['M' => 'F'])))
                : $this->format($format);
        });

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

        \Illuminate\Support\Facades\View::composer('layouts.sidebar', function ($view) {
            $user = auth()->user();
            $view->with('pendingApprovals', $user?->canManage() ? \App\Models\Expense::pending()->reviewableBy($user)->count() : 0);
        });
    }
}
