<form method="post" action="{{ route('ordering.orders.claim', [$token, $order], absolute: false) }}" data-order-claim>
    @csrf
    <button type="submit" class="{{ $claimButtonClass ?? 'so-link' }}">เก็บออเดอร์ไว้ดูย้อนหลัง</button>
</form>
