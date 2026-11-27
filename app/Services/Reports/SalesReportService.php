<?php

namespace App\Services\Reports;

use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesReportService
{
    public function read(SalesReportPeriod $period, bool $withHourlySales = false): ?SalesReport
    {
        if (! Schema::hasTable('payments') || ! Schema::hasTable('orders') || ! Schema::hasTable('order_items')) {
            return null;
        }

        $confirmedPayments = Payment::query()
            ->where('confirmed_at', '>=', $period->startUtc())
            ->where('confirmed_at', '<', $period->endExclusiveUtc())
            ->toBase();

        $totals = (clone $confirmedPayments)
            ->selectRaw('NULL AS name, NULL AS quantity, COALESCE(SUM(net_satang), 0) AS net_satang, COUNT(*) AS confirmed_sessions');

        $menu = Order::query()->billable()
            ->joinSub((clone $confirmedPayments)->select('table_session_id'), 'confirmed_payments', 'confirmed_payments.table_session_id', '=', 'orders.table_session_id')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->whereColumn('order_items.quantity', '>', 'order_items.cancelled_quantity')
            ->groupBy('order_items.menu_item_name')
            ->selectRaw('order_items.menu_item_name AS name, SUM(order_items.quantity - order_items.cancelled_quantity) AS quantity, NULL AS net_satang, NULL AS confirmed_sessions');

        if ($withHourlySales) {
            $totals->selectRaw('CAST(NULL AS TIMESTAMP) AS confirmed_at');
            $menu->selectRaw('CAST(NULL AS TIMESTAMP) AS confirmed_at');
            $hourly = (clone $confirmedPayments)->groupBy('confirmed_at')
                ->selectRaw('NULL AS name, NULL AS quantity, SUM(net_satang) AS net_satang, NULL AS confirmed_sessions, confirmed_at');
        }

        // Keep totals, rankings and the dashboard chart on the same database snapshot.
        $totals->unionAll($menu->toBase());
        if ($withHourlySales) {
            $totals->unionAll($hourly);
        }
        $rows = DB::query()
            ->fromSub($totals, 'report')
            ->orderByRaw('CASE WHEN confirmed_sessions IS NOT NULL THEN 0 WHEN name IS NOT NULL THEN 1 ELSE 2 END')
            ->orderByDesc('quantity')
            ->orderBy('name')
            ->get();

        $summary = $rows->shift();
        $items = [];
        $hourlyNetSatang = $withHourlySales ? array_fill(0, 24, 0) : [];
        foreach ($rows as $row) {
            if ($row->name !== null) {
                $items[] = ['name' => $row->name, 'quantity' => (int) $row->quantity];
            } else {
                $hour = CarbonImmutable::parse($row->confirmed_at, 'UTC')->tz(SalesReportPeriod::TIMEZONE)->hour;
                $hourlyNetSatang[$hour] += (int) $row->net_satang;
            }
        }

        return new SalesReport(
            netSatang: (int) $summary->net_satang,
            confirmedSessions: (int) $summary->confirmed_sessions,
            menuItems: $items,
            hourlyNetSatang: $hourlyNetSatang,
        );
    }
}
