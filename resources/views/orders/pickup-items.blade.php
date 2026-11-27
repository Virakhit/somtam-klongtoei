@use('App\Enums\OrderItemCancellationReason')
@use('App\Services\Payments\CheckoutQuote')

<ul class="pickup-items" role="list">
    @foreach ($order->items as $item)
        <li id="pickup-item-{{ $item->id }}" data-pickup-item="{{ $item->id }}" data-ordered-quantity="{{ $item->quantity }}">
            <div>
                <strong>{{ $item->menu_item_name }} × <span data-pickup-quantity>{{ $item->chargedQuantity() }}</span></strong>
                @if ($item->options_snapshot)
                    <small>{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</small>
                @endif
                <small data-pickup-removed @if (! $item->cancelled_quantity) hidden @endif>ตัดออก {{ $item->cancelled_quantity }} จาก {{ $item->quantity }}</small>
                @if (($canAdjustItems ?? false) && $item->chargedQuantity() > 0)
                    <details class="pickup-adjustment">
                        <summary>ปรับรายการ {{ $item->menu_item_name }}</summary>
                        <form class="pickup-form" method="post" action="{{ route('back-office.pickups.cancellations.preview', ['order' => $order, 'item' => $item]) }}">
                            @csrf
                            <label>จำนวนที่ตัดออก
                                <input name="quantity" type="number" inputmode="numeric" min="1" max="{{ $item->chargedQuantity() }}" value="1" required>
                            </label>
                            <label>เหตุผล
                                <select name="reason" required>
                                    <option value="">เลือกเหตุผล</option>
                                    @foreach (OrderItemCancellationReason::cases() as $reason)
                                        <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button class="pickup-button pickup-button--secondary" type="submit">ทวนยอดหลังปรับ</button>
                        </form>
                    </details>
                @endif
            </div>
            <span data-pickup-line-amount>{{ CheckoutQuote::baht($item->chargedTotalSatang()) }} บาท</span>
        </li>
    @endforeach
</ul>
