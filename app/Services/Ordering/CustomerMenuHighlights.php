<?php

namespace App\Services\Ordering;

use App\Models\Order;
use App\Models\Promotion;
use App\Services\MenuCatalog;
use App\Services\Reports\SalesReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CustomerMenuHighlights
{
    public function __construct(private readonly MenuCatalog $catalog) {}

    /** @return Collection<int, string> */
    public function bestSellersToday(): Collection
    {
        return $this->bestSellerItemsToday()->pluck('name');
    }

    /** @return Collection<int, object{id: int, name: string}> */
    public function bestSellerItemsToday(): Collection
    {
        $today = CarbonImmutable::today(SalesReportPeriod::TIMEZONE)->toDateString();
        $period = new SalesReportPeriod($today, $today);
        $available = $this->catalog->available()->without('options')->select('id', 'name');

        // Link sales to the same catalog item even if the shop has renamed it.
        return Order::query()->billable()
            ->join('payments', 'payments.table_session_id', '=', 'orders.table_session_id')
            ->where('payments.confirmed_at', '>=', $period->startUtc())
            ->where('payments.confirmed_at', '<', $period->endExclusiveUtc())
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->joinSub($available, 'menu', 'menu.id', '=', 'order_items.menu_item_id')
            ->whereColumn('order_items.quantity', '>', 'order_items.cancelled_quantity')
            ->groupBy('menu.id', 'menu.name')
            ->orderByRaw('SUM(order_items.quantity - order_items.cancelled_quantity) DESC')
            ->orderBy('menu.name')
            ->orderBy('menu.id')
            ->toBase()
            ->get(['menu.id', 'menu.name'])
            ->map(fn (object $row): object => (object) ['id' => (int) $row->id, 'name' => $row->name])
            ->uniqueStrict('name')
            ->take(3)
            ->values();
    }

    /** @return Collection<int, Promotion> */
    public function promotionNotices(): Collection
    {
        return Promotion::query()->activeAt(CarbonImmutable::now('UTC'))
            ->orderBy('ends_at')->orderBy('id')
            ->get(['name', 'discount_type', 'discount_value', 'minimum_subtotal_satang', 'ends_at']);
    }
}
