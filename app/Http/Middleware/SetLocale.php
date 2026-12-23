<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language: the signed-in user's saved choice first, then the
 * choice remembered on this device, then the app default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->cookie('locale');

        if (is_string($locale) && isset(User::LOCALES[$locale])) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
