<?php

namespace App\Listeners;

use App\Enums\SystemErrorCategory;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\DB;
use Throwable;

class RecordSystemError
{
    public function handle(RequestHandled $event): void
    {
        if (! $event->response->isServerError()) {
            return;
        }

        try {
            $request = $event->request;
            if ($request->routeIs('back-office.system-alerts.*') || app()->isDownForMaintenance()) {
                return;
            }

            $category = match (true) {
                $request->routeIs('ordering.payments.*', 'ordering.orders.promotion', 'back-office.payments.*') => SystemErrorCategory::Payments,
                $request->routeIs('ordering.orders.*', 'back-office.orders.*', 'back-office.kitchen.*') => SystemErrorCategory::Orders,
                default => SystemErrorCategory::Application,
            };

            $time = now('UTC');
            $alerts = DB::table('system_error_alerts');
            $inserted = $alerts->insertOrIgnore(['category' => $category->value, 'occurred_at' => $time]);
            if (! $inserted) {
                // Concurrent requests can finish writing out of order.
                $alerts->where('category', $category->value)->where('occurred_at', '<', $time)
                    ->update(['occurred_at' => $time]);
            }
        } catch (Throwable) {
            // Alert storage is best effort. Preserve the original HTTP response.
        }
    }
}
