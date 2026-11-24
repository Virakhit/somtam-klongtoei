<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class ConfigureQuickTunnel
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isFromTrustedProxy() && $request->isSecure() && str_ends_with($request->getHost(), '.trycloudflare.com')) {
            config(['app.debug' => false, 'dev.origin' => null]);

            // A Quick Tunnel serves the compiled assets without exposing the LAN Vite server.
            Vite::useHotFile(storage_path('framework/cache/quick-tunnel-vite.hot'));
        }

        return $next($request);
    }
}
