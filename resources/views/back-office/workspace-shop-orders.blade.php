@if ($orders->isNotEmpty())
    <table class="overview-records overview-records--orders">
        <thead><tr><th scope="col">ออเดอร์ / โต๊ะ</th><th scope="col">สถานะ</th><th scope="col" class="overview-amount">ยอดอาหาร</th></tr></thead>
        <tbody>
            @foreach ($orders as $order)
                @php($items = $queue ? $order->items->filter(fn ($item) => $item->preparationQuantity() > 0) : $order->items)
                <tr data-order-id="{{ $order->id }}">
                    <td>
                        <strong>{{ $order->isPickup() ? $order->pickupNumber() : '#'.$order->id }}<span class="overview-order-table">{{ $order->isPickup() ? 'รับที่ร้าน' : $order->tableSession->table->name }}</span></strong>
                        <small>{{ $items->pluck('menu_item_name')->implode(', ') }}</small>
                    </td>
                    <td><span class="overview-status overview-status--{{ $order->status->value }}">{{ $order->isPickup() ? $order->status->pickupLabel() : $order->status->label() }}</span></td>
                    <td class="overview-amount">{{ $order->status === \App\Enums\OrderStatus::Cancelled ? '—' : '฿'.\App\Services\Payments\CheckoutQuote::baht($order->chargedTotalSatang()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p class="overview-empty">{{ $empty }}</p>
@endif
