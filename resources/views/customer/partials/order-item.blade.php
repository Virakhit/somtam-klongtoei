<div class="customer-order-item">
    <span class="customer-order-item__quantity" aria-label="จำนวน {{ $item->chargedQuantity() }}">×{{ $item->chargedQuantity() }}</span>
    <div class="customer-order-item__name">
        @if ($withReview ?? false)
            <h3>{{ $item->menu_item_name }}</h3>
        @else
            <strong>{{ $item->menu_item_name }}</strong>
        @endif
        @if ($item->options_snapshot)
            <p>{{ collect($item->options_snapshot)->pluck('name')->filter()->implode(' · ') }}</p>
        @endif
        @if ($item->cancelled_quantity > 0)
            <small>ตัดออก {{ $item->cancelled_quantity }} จาก {{ $item->quantity }}</small>
        @endif
    </div>
    <span class="customer-amount">฿{{ number_format($item->chargedTotalSatang() / 100, 2) }}</span>
</div>
