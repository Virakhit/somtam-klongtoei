@use('App\Enums\OrderStatus')
@use('App\Enums\OrderItemCancellationReason')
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
                    @php
                        $chargedQuantity = $item->chargedQuantity();
                        $hadError = session('cancellation_item') === $item->id;
                    @endphp
                    <li id="payment-item-{{ $item->id }}">
                        @if ($chargedQuantity > 0)
                            <details class="payment-item-adjustment" @if ($hadError || request()->integer('adjust') === $item->id) open @endif>
                                <summary class="payment-item-line" aria-label="ปรับรายการ {{ $item->menu_item_name }} จำนวนที่คิดเงิน {{ $chargedQuantity }} มูลค่า {{ CheckoutQuote::baht($item->chargedTotalSatang()) }} บาท">
                        @else
                            <div class="payment-item-line">
                        @endif
                        <img class="payment-item-photo" src="{{ $item->menuItem?->displayImageUrl() ?? asset('images/menu-item-placeholder.webp') }}"
                            alt="" width="56" height="44" loading="lazy" decoding="async">
                        <span class="payment-item-quantity" aria-label="จำนวนที่คิดเงิน {{ $chargedQuantity }}">{{ $chargedQuantity }} ×</span>
                        <span class="payment-item-name">
                            <strong>{{ $item->menu_item_name }}</strong>
                            @if ($item->options_snapshot)
                                <span class="payment-muted">{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</span>
                            @endif
                            @if ($item->cancelled_quantity > 0)
                                <span class="payment-muted">สั่ง {{ $item->quantity }} · ตัดออก {{ $item->cancelled_quantity }}</span>
                            @endif
                        </span>
                        <span class="payment-item-cost">
                            <span class="payment-number">{{ CheckoutQuote::baht($item->chargedTotalSatang()) }} บาท</span>
                            @if ($chargedQuantity > 0)
                                <span class="payment-item-edit-label">ปรับรายการ <x-back-office-icon name="chevron" /></span>
                            @endif
                        </span>
                        @if ($chargedQuantity > 0)
                                </summary>
                                <form class="payment-item-adjustment-form" method="post"
                                    action="{{ route('back-office.payments.cancellations.preview', ['tableSession' => $selected->id, 'item' => $item->id]) }}">
                                    @csrf
                                    <input type="hidden" name="method" value="{{ $method->value }}">
                                    <label>จำนวนที่ไม่ได้รับ
                                        <select name="quantity" required>
                                            @for ($quantity = 1; $quantity <= $chargedQuantity; $quantity++)
                                                <option value="{{ $quantity }}" @selected($hadError && old('quantity') == $quantity)>{{ $quantity }}</option>
                                            @endfor
                                        </select>
                                    </label>
                                    <label>เหตุผล
                                        <select name="reason" required>
                                            <option value="">เลือกเหตุผล</option>
                                            @foreach (OrderItemCancellationReason::cases() as $reason)
                                                <option value="{{ $reason->value }}" @selected($hadError && old('reason') === $reason->value)>{{ $reason->label() }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <button type="submit" class="payment-action payment-action--secondary">ทวนยอดหลังปรับ</button>
                                </form>
                            </details>
                        @else
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
