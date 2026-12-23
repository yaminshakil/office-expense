<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pages for managers and admins. */
class EnsureUserCanManage
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canManage(), 403, __('Only a manager or admin can access this page.'));

        return $next($request);
    }
}
