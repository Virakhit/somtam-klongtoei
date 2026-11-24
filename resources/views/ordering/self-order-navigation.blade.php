<div class="so-nav-band">
    <nav class="so-wrap so-navigation" aria-label="การสั่งอาหารของรอบโต๊ะ">
        <a href="{{ route('ordering.orders.create', $token, absolute: false) }}" @if ($active === 'menu') aria-current="page" @endif>
            <x-back-office-icon name="cutlery" /> เมนู
        </a>
        <a href="{{ route('ordering.orders.index', $token, absolute: false) }}" @if ($active === 'orders') aria-current="page" @endif>
            <x-back-office-icon name="receipt" /> ออเดอร์ของคุณ
        </a>
        <a href="{{ route('ordering.payments.show', $token, absolute: false) }}" data-payment-link>
            <x-back-office-icon name="wallet" /> ชำระเงิน
        </a>
    </nav>
</div>
