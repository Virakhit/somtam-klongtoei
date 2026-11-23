@php
    $shop = $role === App\Enums\BackOfficeRole::Shop;
    $title = $shop ? 'ภาพรวมร้าน' : 'ภาพรวมระบบ';
    $links = $shop ? [
        ['โต๊ะและสถานะ', 'table', '#tables'],
        ['ออเดอร์ล่าสุด', 'receipt', '#orders'],
        ['ยอดขาย', 'chart', '#sales'],
        ['เมนูขายดี', 'cutlery', '#popular'],
        ['รีวิวลูกค้า', 'star', '#reviews'],
    ] : [
        ['บัญชีทั้งหมด', 'users', route('back-office.admin').'#accounts'],
        ['บัญชีร้านค้า', 'shop', route('back-office.admin', ['account' => 'shop']).'#accounts'],
        ['บัญชีพนักงาน', 'employee', route('back-office.admin', ['account' => 'employee']).'#accounts'],
        ['บัญชีผู้ดูแลระบบ', 'admin', route('back-office.admin', ['account' => 'admin']).'#accounts'],
        ['บัญชีใหม่รายวัน', 'chart', '#activity'],
    ];
@endphp

<x-back-office-workspace :title="$title" :dashboard-current="$shop || $selected === null">
    <x-slot:dashboardNavigation>
        @foreach ($links as [$label, $icon, $url])
            <a href="{{ $url }}" @if (! $shop && $selected?->value === $icon) aria-current="page" @endif>
                <x-back-office-icon :name="$icon" /> {{ $label }}
            </a>
        @endforeach
    </x-slot:dashboardNavigation>

    @include($shop ? 'back-office.workspace-shop' : 'back-office.workspace-admin')
</x-back-office-workspace>
