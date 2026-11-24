<header class="customer-auth__intro">
    <h1 id="customer-title">{{ $title }}</h1>
    <p>{{ $subtitle }}</p>
</header>

@if ($selection)
    <div class="customer-claim-note">
        <span class="customer-claim-note__mark">
            <x-back-office-icon name="receipt" />
        </span>
        <div>
            <strong>ออเดอร์ #{{ $selection['order'] }} รอยืนยัน</strong>
            <p>{{ $nextStep }} ตรวจรายการและยืนยันก่อนปิดรอบโต๊ะ</p>
        </div>
    </div>
    <nav class="customer-auth__choices" aria-label="เลือกวิธีเข้าใช้บัญชี">
        <a href="{{ route('customer.register') }}" @if (request()->routeIs('customer.register')) aria-current="page" @endif>สมัครสมาชิก</a>
        <a href="{{ route('customer.login') }}" @if (request()->routeIs('customer.login')) aria-current="page" @endif>เข้าสู่ระบบ</a>
    </nav>
@endif
