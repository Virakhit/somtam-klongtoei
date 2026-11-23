<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class RequireTableAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Gate::any(['access-shop', 'access-admin', 'access-employee']), 403);

        return $next($request);
    }
}
