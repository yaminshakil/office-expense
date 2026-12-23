<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class, \App\Http\Middleware\EnsureUserIsActive::class]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'manage' => \App\Http\Middleware\EnsureUserCanManage::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The page was open too long (419): explain it instead of a bare error page.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $message = __('This page was open for too long. Please try again.');

            return $request->user()
                ? back()->withInput($request->except('_token', 'password', 'password_confirmation', 'current_password'))->with('error', $message)
                : redirect()->route('login')->withInput($request->only('email'))->with('status', $message);
        });
    })->create();
