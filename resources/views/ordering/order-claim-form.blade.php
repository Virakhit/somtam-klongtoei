<form method="post" action="{{ route('ordering.orders.claim', [$token, $order], absolute: false) }}" data-order-claim>
    @csrf
    @guest
        <input type="hidden" name="continue_selecting" value="1">
    @endguest
    <button type="submit" class="{{ $claimButtonClass ?? 'so-link' }}" @disabled(isset($selected[$order->id]))>
        {{ isset($selected[$order->id]) ? 'เลือกแล้ว' : 'เก็บออเดอร์ไว้ดูย้อนหลัง' }}
    </button>
</form>
