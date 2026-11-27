<form method="post" action="{{ route('ordering.orders.claim', [$token, $order->id]) }}" data-customer-submit>
    @csrf
    @guest
        <input type="hidden" name="continue_selecting" value="1">
    @endguest
    <button @class(['customer-button', 'customer-button--primary' => $primary, 'customer-button--secondary' => ! $primary])
        type="submit" data-pending-label="กำลังเลือกออเดอร์…" @disabled(isset($selected[$order->id]))
        @unless ($primary) aria-label="{{ isset($selected[$order->id]) ? 'เลือกแล้ว' : 'เก็บเพื่อรีวิว' }} ออเดอร์ #{{ $order->id }}" @endunless>
        {{ isset($selected[$order->id]) ? 'เลือกแล้ว' : 'เก็บออเดอร์เพื่อรีวิว' }}
    </button>
</form>
