<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePromotionManager
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canAny(['access-shop', 'access-admin']), 403);

        return $next($request);
    }
}
