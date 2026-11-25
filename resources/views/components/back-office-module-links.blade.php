@props(['cards' => false])

@php
    $user = auth()->user();
    $role = $user?->back_office_role;
    $groups = [
        'งานหน้าร้าน' => [
            ['tables', 'table', 'โต๊ะและ QR', true, 'ดูสถานะโต๊ะ เปิดรอบ และแสดง QR'],
            ['menu', 'cutlery', 'เมนูอาหาร', true, 'ดูรายการอาหารและสลับสถานะขาย'],
            ['orders', 'receipt', 'ออเดอร์', true, 'รับออเดอร์และสั่งแทนลูกค้า'],
            ['pickups', 'tag', 'คิวกลับบ้าน', true, 'ดูเลขรับอาหาร รับชำระ และส่งมอบที่ร้าน'],
            ['kitchen', 'kitchen', 'จอครัว', true, 'รับงาน ติดตามการทำอาหาร และยืนยันการเสิร์ฟ'],
            ['payments', 'wallet', 'ชำระเงิน', true, 'ตรวจยอดโอนและยืนยันเพื่อปิดรอบ'],
        ],
        'จัดการร้าน' => [
            ['inventory', 'inventory', 'สต๊อกวัตถุดิบและสูตรอาหาร', false, 'ดูยอดคงเหลือ บันทึกสต๊อก และกำหนดสูตรอาหาร'],
            ['promotions', 'tag', 'โปรโมชัน', false, 'จัดการส่วนลดและช่วงเวลาที่ใช้ได้'],
            ['reports', 'chart', 'รายงาน', false, 'ดูยอดขายและเมนูขายดีตามช่วงวันที่'],
            ['reviews', 'star', 'รีวิว', true, 'อ่านคะแนนและความคิดเห็นจากลูกค้า'],
        ],
        'บัญชีและระบบ' => [
            ['accounts', 'users', 'บัญชีผู้ใช้', false, 'จัดการบัญชีและสิทธิ์เข้าหลังร้าน'],
            ['settings', 'settings', 'ตั้งค่าร้าน', false, 'แก้ไขชื่อร้าน ข้อมูลติดต่อ และเวลาเปิดบริการ'],
        ],
    ];

    if (! $cards && $user?->can('view-system-alerts')) {
        $groups['บัญชีและระบบ'][] = ['system-alerts', 'alert', 'แจ้งเตือนระบบ', false, ''];
    }
@endphp

@if ($role instanceof \App\Enums\BackOfficeRole)
    @foreach ($groups as $heading => $modules)
        @php
            $visibleModules = array_filter($modules, fn ($module) =>
                ($module[3] || $role !== \App\Enums\BackOfficeRole::Employee)
                && \Illuminate\Support\Facades\Route::has("back-office.{$module[0]}.index")
            );
        @endphp
        @continue($visibleModules === [])

        @unless ($cards)
            <div class="workspace-nav__group">
                <p class="workspace-nav__label">{{ $heading }}</p>
                <ul class="workspace-nav__list" role="list" aria-label="{{ $heading }}">
        @endunless

        @foreach ($visibleModules as [$module, $icon, $label, $employeeCanView, $description])
            @php
                $route = "back-office.{$module}.index";
                $current = request()->routeIs("back-office.{$module}.*");
            @endphp
            @if ($cards)
                <a href="{{ route($route) }}" @if ($current) aria-current="page" @endif>
                    <span class="workspace-module-icon"><x-back-office-icon :name="$icon" /></span>
                    <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                    <x-back-office-icon class="workspace-module-arrow" name="arrow-right" />
                </a>
            @else
                <li>
                    <a href="{{ route($route) }}" @if ($current) aria-current="page" @endif>
                        <x-back-office-icon :name="$icon" />
                        <span>{{ $label }}</span>
                    </a>
                </li>
            @endif
        @endforeach

        @unless ($cards)
                </ul>
            </div>
        @endunless
    @endforeach
@endif
