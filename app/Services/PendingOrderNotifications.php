<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

class PendingOrderNotifications
{
    public const FEED_LIMIT = 10;

    /** @return array{count: int, latest_url: ?string} */
    public function summary(): array
    {
        $pending = $this->query();
        $count = (clone $pending)->count();
        $latest = $count === 0 ? null : $pending->first(['id', 'table_session_id', 'source']);

        return ['count' => $count, 'latest_url' => $latest ? $this->url($latest) : null];
    }

    /** @return array{count: int, items: list<array{id: int, destination: string, source: string, url: string}>} */
    public function feed(): array
    {
        $pending = $this->query();

        return [
            'count' => (clone $pending)->count(),
            'items' => $pending->with(['tableSession:id,table_id', 'tableSession.table:id,name'])
                ->limit(self::FEED_LIMIT)->get(['id', 'table_session_id', 'source'])
                ->map(fn (Order $order) => [
                    'id' => $order->id,
                    'destination' => $order->isPickup() ? $order->pickupNumber() : $order->tableSession->table->name,
                    'source' => $order->source->label(),
                    'url' => $this->url($order),
                ])->all(),
        ];
    }

    /** @return Builder<Order> */
    private function query(): Builder
    {
        return Order::query()->where('status', OrderStatus::Pending->value)
            ->whereHas('tableSession', fn ($query) => $query->open())
            ->whereHas('items', fn ($items) => $items->needsPreparation())
            ->latest('id');
    }

    private function url(Order $order): string
    {
        return $order->isPickup()
            ? route('back-office.pickups.show', $order)
            : route('back-office.orders.index', [
                'table_session_id' => $order->table_session_id,
                'new_order' => $order->id,
            ]).'#order-'.$order->id;
    }
}
