@use('App\Enums\OrderStatus')
@use('App\Services\Payments\CheckoutQuote')

<div class="payment-items">
    <p class="payment-muted payment-served-count">เสิร์ฟแล้ว {{ $orders->whereStrict('status', OrderStatus::Served)->count() }} จาก {{ $orders->count() }} ออเดอร์</p>

    @foreach ($orders as $order)
        <section class="payment-item-order" aria-labelledby="payment-order-{{ $order->id }}">
            <header class="payment-items-heading payment-item-order-heading">
                <div class="payment-person">
                    <h3 id="payment-order-{{ $order->id }}">ออเดอร์ #{{ $order->id }}</h3>
                    <p class="payment-muted payment-order-recorder">@include('back-office.orders.recorder')</p>
                </div>
                <span class="payment-state {{ $order->status === OrderStatus::Served ? 'payment-state--served' : 'payment-state--waiting' }}">
                    <x-back-office-icon :name="$order->status === OrderStatus::Served ? 'check' : 'clock'" />
                    {{ $order->status->label() }}
                </span>
            </header>
            <ul class="payment-item-lines" role="list">
                @foreach ($order->items as $item)
                    <li>
                        <img class="payment-item-photo" src="{{ $item->menuItem?->displayImageUrl() ?? asset('images/menu-item-placeholder.webp') }}"
                            alt="" width="56" height="44" loading="lazy" decoding="async">
                        <span class="payment-item-quantity" aria-label="จำนวน {{ $item->quantity }}">{{ $item->quantity }} ×</span>
                        <div class="payment-item-name">
                            <strong>{{ $item->menu_item_name }}</strong>
                            @if ($item->options_snapshot)
                                <p class="payment-muted">{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</p>
                            @endif
                        </div>
                        <span class="payment-number">{{ CheckoutQuote::baht($item->line_total_satang) }} บาท</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
