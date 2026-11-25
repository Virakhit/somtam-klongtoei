<?php

namespace App\Http\Middleware;

use Illuminate\Cache\RateLimiter;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ThrottleTableServiceCalls extends ThrottleRequests
{
    public function __construct(RateLimiter $limiter)
    {
        $store = config('cache.limiter') ?? config('cache.default');
        $cache = config("cache.stores.{$store}");
        if (($cache['driver'] ?? null) === 'database' && DB::connection($cache['connection'] ?? null)->getDriverName() === 'sqlite') {
            // A database cache counter upgrades a SQLite read transaction to a write under concurrent calls.
            $limiter = new RateLimiter(Cache::store('file'));
        }

        parent::__construct($limiter);
    }

    protected function resolveRequestSignature($request)
    {
        return parent::resolveRequestSignature($request).'|'.hash('sha256', (string) $request->route('token'));
    }
}
