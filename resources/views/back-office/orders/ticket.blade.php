<li class="orders-queue-ticket" id="order-{{ $order->id }}" tabindex="-1">
    <div class="orders-queue-ticket__head">
        <div>
            <h3>ออเดอร์ #{{ $order->id }}</h3>
            <p class="orders-ticket-recorder">@include('back-office.orders.recorder')</p>
            <p class="orders-ticket-meta">
                <time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->timezone('Asia/Bangkok')->format('H:i') }} น.</time>
                <span>· {{ $order->source->label() }}</span>
            </p>
        </div>
        <span @class(['orders-status', 'orders-status--'.$order->status->value])>{{ $order->status->label() }}</span>
    </div>

    <ul class="orders-queue-ticket__items" aria-label="รายการอาหาร">
        @foreach ($order->items as $item)
            <li>
                <strong class="orders-ticket-quantity">{{ $item->chargedQuantity() }}<span aria-hidden="true">×</span><span class="orders-sr-only"> ที่</span></strong>
                <div>
                    <span>{{ $item->menu_item_name }}</span>
                    @if ($item->options_snapshot)
                        <small>{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</small>
                    @endif
                    @if ($item->cancelled_quantity > 0)
                        <small>ตัดออก {{ $item->cancelled_quantity }} จาก {{ $item->quantity }}</small>
                    @endif
                </div>
                <span class="orders-ticket-line-total">฿{{ number_format($item->chargedTotalSatang() / 100, 2) }}</span>
            </li>
        @endforeach
    </ul>

    @php
        $shortages = $stockShortages[$order->id] ?? [];
    @endphp
    @include('back-office.orders.stock-shortage')

    <div class="orders-queue-ticket__end">
        <strong>รวม ฿{{ number_format($order->chargedTotalSatang() / 100, 2) }}</strong>
        @if (! $roundClosed && $order->status !== \App\Enums\OrderStatus::Cancelled)
            <div class="orders-actions">
                @if ($next = $order->status->next())
                    @php
                        $actionLabel = match ($next) {
                            \App\Enums\OrderStatus::Accepted => 'รับออเดอร์',
                            \App\Enums\OrderStatus::Preparing => 'เริ่มเตรียม',
                            \App\Enums\OrderStatus::Ready => 'แจ้งพร้อมเสิร์ฟ',
                            \App\Enums\OrderStatus::Served => 'บันทึกว่าเสิร์ฟแล้ว',
                        };
                        $actionLabel = $shortages && ! $automaticStockPause ? 'ตรวจของแล้ว · '.$actionLabel : $actionLabel;
                    @endphp
                    <form action="{{ route('back-office.orders.update', $order) }}" method="post" data-advance-order>
                        @csrf
                        @method('PATCH')
                        <button @class(['orders-button', $order->status === \App\Enums\OrderStatus::Pending ? 'orders-button--primary' : 'orders-button--secondary'])
                            name="status" value="{{ $next->value }}"
                            @disabled($shortages && $automaticStockPause)
                            data-next-label="{{ $next->label() }}">{{ $actionLabel }}</button>
                    </form>
                    @if ($shortages && $automaticStockPause)
                        <a href="{{ url()->full() }}#order-{{ $order->id }}" data-order-refresh class="orders-button orders-button--quiet">ตรวจสต็อกอีกครั้ง</a>
                    @endif
                @endif
                @if (! ($roundPaid ?? false))
                    @can('cancel', $order)
                        <form action="{{ route('back-office.orders.cancel', $order) }}" method="post" data-cancel-order="#{{ $order->id }}">
                            @csrf
                            @method('PATCH')
                            <button class="orders-button orders-button--danger">ยกเลิกออเดอร์</button>
                        </form>
                    @endcan
                @endif
            </div>
        @endif
    </div>
    <div class="orders-notice orders-notice--error orders-queue-ticket__error" data-order-action-error role="alert" tabindex="-1" hidden>
        <span data-order-action-message></span>
        <a href="{{ url()->full() }}#order-{{ $order->id }}" data-order-refresh class="orders-button orders-button--quiet">โหลดคิวใหม่</a>
    </div>
</li>
