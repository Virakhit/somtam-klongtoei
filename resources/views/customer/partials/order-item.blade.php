<div class="customer-order-item">
    <span class="customer-order-item__quantity" aria-label="จำนวน {{ $item->quantity }}">×{{ $item->quantity }}</span>
    <div class="customer-order-item__name">
        @if ($withReview ?? false)
            <h3>{{ $item->menu_item_name }}</h3>
        @else
            <strong>{{ $item->menu_item_name }}</strong>
        @endif
        @if ($item->options_snapshot)
            <p>{{ collect($item->options_snapshot)->pluck('name')->filter()->implode(' · ') }}</p>
        @endif
    </div>
    <span class="customer-amount">฿{{ number_format($item->line_total_satang / 100, 2) }}</span>
</div>
