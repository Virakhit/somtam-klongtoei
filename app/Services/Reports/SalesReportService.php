<?php

namespace App\Services\Reports;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesReportService
{
    public function read(SalesReportPeriod $period): ?SalesReport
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
            ->joinSub($confirmedPayments->select('table_session_id'), 'confirmed_payments', 'confirmed_payments.table_session_id', '=', 'orders.table_session_id')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->whereColumn('order_items.quantity', '>', 'order_items.cancelled_quantity')
            ->groupBy('order_items.menu_item_name')
            ->selectRaw('order_items.menu_item_name AS name, SUM(order_items.quantity - order_items.cancelled_quantity) AS quantity, NULL AS net_satang, NULL AS confirmed_sessions');

        // One statement keeps the totals and item counts on the same database snapshot.
        $rows = DB::query()
            ->fromSub($totals->unionAll($menu->toBase()), 'report')
            ->orderByRaw('CASE WHEN name IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('quantity')
            ->orderBy('name')
            ->get();

        $summary = $rows->shift();

        return new SalesReport(
            netSatang: (int) $summary->net_satang,
            confirmedSessions: (int) $summary->confirmed_sessions,
            menuItems: $rows->map(fn (object $row) => [
                'name' => $row->name,
                'quantity' => (int) $row->quantity,
            ])->all(),
        );
    }
}
