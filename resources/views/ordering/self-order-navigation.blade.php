<div class="so-nav-band">
    <div class="so-wrap so-nav-inner">
        <nav class="so-navigation" aria-label="การสั่งอาหารของรอบโต๊ะ">
            <a href="{{ route('ordering.orders.create', $token, absolute: false) }}" @if ($active === 'menu') aria-current="page" @endif>
                <x-back-office-icon name="cutlery" /> เมนู
            </a>
            <a href="{{ route('ordering.orders.index', $token, absolute: false) }}" @if ($active === 'orders') aria-current="page" @endif>
                <x-back-office-icon name="receipt" /> ออเดอร์ของคุณ
            </a>
            @if ($active === 'menu')
                <a href="{{ route('takeaway.index', absolute: false) }}"><x-back-office-icon name="tag" /> สั่งกลับบ้าน</a>
            @endif
        </nav>
        @include('ordering.service-call')
    </div>
</div>
