<?php

namespace App\Http\Middleware;

use App\Support\DailyTasks;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fallback for machines without a cron/Task Scheduler entry: the first
 * signed-in request each day records any auto-create bills that are due.
 */
class GenerateRecurringExpenses
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && Cache::add('recurring-generated:'.now()->toDateString(), true, now()->endOfDay())) {
            DailyTasks::run();
        }

        return $next($request);
    }
}
