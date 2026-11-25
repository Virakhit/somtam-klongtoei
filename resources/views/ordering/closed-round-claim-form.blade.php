<form method="post" action="{{ route('ordering.orders.claim', [$token, $order->id]) }}" data-customer-submit>
    @csrf
    <button @class(['customer-button', 'customer-button--primary' => $primary, 'customer-button--secondary' => ! $primary])
        type="submit" data-pending-label="กำลังเปิดออเดอร์…" @unless ($primary) aria-label="เก็บเพื่อรีวิว ออเดอร์ #{{ $order->id }}" @endunless>
        {{ $primary ? ($member ? 'เก็บออเดอร์เพื่อรีวิว' : 'เข้าสู่ระบบเพื่อรีวิว') : 'เก็บเพื่อรีวิว' }}
    </button>
</form>
