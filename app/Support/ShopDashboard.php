<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\Table;
use App\Services\Reports\SalesReportPeriod;
use App\Services\Reports\SalesReportService;

class ShopDashboard
{
    public function __construct(private SalesReportService $reports) {}

    public function snapshot(SalesReportPeriod $period): array
    {
        $activeOrders = Order::query()->whereNotIn('status', [OrderStatus::Served, OrderStatus::Cancelled])
            ->whereHas('tableSession', fn ($query) => $query->open())
            ->whereHas('items', fn ($query) => $query->whereColumn('quantity', '>', 'preparation_cancelled_quantity'));
        $dailyOrders = Order::query()->where('created_at', '>=', $period->startUtc())
            ->where('created_at', '<', $period->endExclusiveUtc());
        $orderRelations = ['tableSession.table:id,name', 'items'];
        $reviews = Review::query()->where('created_at', '>=', $period->startUtc())
            ->where('created_at', '<', $period->endExclusiveUtc())
            ->selectRaw('COUNT(*) AS review_count, AVG(rating) AS average_rating')->first();

        $tableModels = Table::query()->with('activeSession.payment')->orderBy('name')->get();
        $roundIds = $tableModels->pluck('activeSession.id')->filter()->all();
        $roundsWithOrders = Order::query()->billable()->whereIn('table_session_id', $roundIds)
            ->distinct()->pluck('table_session_id')->flip();
        $roundsWithQueue = (clone $activeOrders)->whereIn('table_session_id', $roundIds)
            ->distinct()->pluck('table_session_id')->flip();

        $tables = $tableModels->map(function (Table $table) use ($roundsWithOrders, $roundsWithQueue): array {
            $round = $table->activeSession;
            $status = match (true) {
                $round === null => 'available',
                $round->payment !== null => 'paid',
                $roundsWithOrders->has($round->id) && ! $roundsWithQueue->has($round->id) => 'checkout',
                default => 'occupied',
            };

            return ['name' => $table->name, 'status' => $status, 'paidSatang' => $round?->payment?->net_satang];
        })->all();

        $report = $this->reports->read($period, withHourlySales: true);
        $hourly = $report?->hourlyNetSatang ?? [];

        return [
            'tables' => $tables,
            'queue' => $activeOrders->with($orderRelations)->oldest()->orderBy('id')->limit(5)->get(),
            'orders' => (clone $dailyOrders)->with($orderRelations)->latest()->orderByDesc('id')->limit(5)->get(),
            'orderCount' => $dailyOrders->count(),
            'reviewCount' => (int) $reviews->review_count,
            'averageRating' => $reviews->average_rating,
            'report' => $report,
            'hourly' => array_map(
                fn (int $hour, int $satang) => ['label' => sprintf('%02d:00', $hour), 'value' => $satang / 100],
                array_keys($hourly), $hourly,
            ),
            'popular' => array_slice($report?->menuItems ?? [], 0, 3),
        ];
    }
}
