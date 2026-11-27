<header class="customer-order__heading">
    <div class="customer-order__identity">
        <x-back-office-icon name="receipt" />
        <h2 id="order-title-{{ $order->id }}">ออเดอร์ #{{ $order->id }}</h2>
    </div>
    @if ($showTotal ?? false)
        <strong class="customer-order__amount customer-amount"><span class="customer-sr-only">ยอดออเดอร์ </span>฿{{ number_format($order->chargedTotalSatang() / 100, 2) }}</strong>
    @endif
    <span class="customer-order-state" data-status="{{ $order->status->value }}" @if ($roundIsClosed ?? false) data-round-closed @endif>
        <span class="customer-sr-only">สถานะออเดอร์ </span>{{ $order->status->label() }}
    </span>
    <time datetime="{{ $order->created_at->toIso8601String() }}">
        {{ $order->created_at->copy()->timezone('Asia/Bangkok')->locale('th')->isoFormat('D MMM YYYY เวลา HH:mm') }}
    </time>
</header>
