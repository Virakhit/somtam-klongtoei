<header class="customer-auth__intro">
    <h1 id="customer-title">{{ $title }}</h1>
    <p>{{ $subtitle }}</p>
    @include('customer.partials.auth-visual')
</header>

@if ($selection)
    <div class="customer-claim-note">
        <span class="customer-claim-note__mark">
            <x-back-office-icon name="receipt" />
        </span>
        <div>
            @if (count($selection['orders']) === 1)
                <strong>ออเดอร์ #{{ array_key_first($selection['orders']) }} รอยืนยัน</strong>
            @else
                <strong>เลือกไว้ {{ count($selection['orders']) }} ออเดอร์</strong>
                <p>ออเดอร์ #{{ implode(', #', array_keys($selection['orders'])) }}</p>
            @endif
            <p>{{ $nextStep }} ตรวจรายการและยืนยันเพื่อเก็บออเดอร์ที่เลือก เก็บได้ภายใน 24 ชั่วโมงหลังปิดรอบโต๊ะ</p>
        </div>
    </div>
    <nav class="customer-auth__choices" aria-label="เลือกวิธีเข้าใช้บัญชี">
        <a href="{{ route('customer.register') }}" @if (request()->routeIs('customer.register')) aria-current="page" @endif>สมัครสมาชิก</a>
        <a href="{{ route('customer.login') }}" @if (request()->routeIs('customer.login')) aria-current="page" @endif>เข้าสู่ระบบ</a>
    </nav>
    <form method="post" action="{{ route('customer.claim.cancel') }}" data-customer-submit>
        @csrf
        @method('DELETE')
        <button class="customer-link" type="submit">ล้างรายการที่เลือก</button>
    </form>
@elseif (session(App\Services\Reviews\OrderClaim::REVIEW_ROUND_SESSION))
    <p class="customer-claim-note">หลังเข้าสู่ระบบ คุณจะไปยังออเดอร์ของรอบโต๊ะที่เลือก</p>
@elseif ($menuToken = session('customer_qr_menu.token'))
    <a class="customer-link customer-auth__return" href="{{ route('ordering.orders.create', $menuToken, absolute: false) }}">กลับไปสั่งอาหาร</a>
@endif
