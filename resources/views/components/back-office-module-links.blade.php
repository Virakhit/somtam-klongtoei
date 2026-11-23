@props(['cards' => false])

@php
    $role = auth()->user()?->back_office_role;
    $modules = [
        ['tables', 'table', 'โต๊ะและ QR', true, 'ดูสถานะโต๊ะ เปิดรอบ และแสดง QR'],
        ['menu', 'cutlery', 'เมนูอาหาร', true, 'ดูรายการอาหารและสลับสถานะขาย'],
        ['inventory', 'tag', 'สต๊อกวัตถุดิบและสูตรอาหาร', false, 'ดูยอดคงเหลือ บันทึกสต๊อก และกำหนดสูตรอาหาร'],
        ['orders', 'receipt', 'ออเดอร์', true, 'รับออเดอร์และสั่งแทนลูกค้า'],
        ['kitchen', 'cutlery', 'จอครัว', true, 'รับงาน ติดตามการทำอาหาร และยืนยันการเสิร์ฟ'],
        ['payments', 'wallet', 'ชำระเงิน', true, 'ตรวจยอดโอนและยืนยันเพื่อปิดรอบ'],
        ['promotions', 'tag', 'โปรโมชัน', false, 'จัดการส่วนลดและช่วงเวลาที่ใช้ได้'],
        ['reports', 'chart', 'รายงาน', false, 'ดูยอดขายและเมนูขายดีตามช่วงวันที่'],
        ['reviews', 'star', 'รีวิว', true, 'อ่านคะแนนและความคิดเห็นจากลูกค้า'],
        ['accounts', 'users', 'บัญชีผู้ใช้', false, 'จัดการบัญชีและสิทธิ์เข้าหลังร้าน'],
        ['settings', 'settings', 'ตั้งค่าร้าน', false, 'แก้ไขชื่อร้าน ข้อมูลติดต่อ และเวลาเปิดบริการ'],
    ];
@endphp

@if ($role instanceof \App\Enums\BackOfficeRole)
    @foreach ($modules as [$module, $icon, $label, $employeeCanView, $description])
        @php($route = "back-office.{$module}.index")
        @if (($employeeCanView || $role !== \App\Enums\BackOfficeRole::Employee) && \Illuminate\Support\Facades\Route::has($route))
            <a href="{{ route($route) }}" @if (request()->routeIs("back-office.{$module}.*")) aria-current="page" @endif>
                @if ($cards)
                    <span class="workspace-module-icon"><x-back-office-icon :name="$icon" /></span>
                    <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                    <x-back-office-icon class="workspace-module-arrow" name="arrow-right" />
                @else
                    <x-back-office-icon :name="$icon" /> {{ $label }}
                @endif
            </a>
        @endif
    @endforeach
@endif
