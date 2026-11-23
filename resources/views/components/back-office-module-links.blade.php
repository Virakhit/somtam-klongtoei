@php
    $role = auth()->user()?->back_office_role;
    $modules = [
        ['tables', 'table', 'โต๊ะและ QR', true],
        ['menu', 'cutlery', 'เมนูอาหาร', true],
        ['orders', 'receipt', 'ออเดอร์', true],
        ['payments', 'wallet', 'ชำระเงิน', true],
        ['promotions', 'tag', 'โปรโมชัน', false],
        ['reports', 'chart', 'รายงาน', false],
        ['reviews', 'star', 'รีวิว', true],
        ['accounts', 'users', 'บัญชีผู้ใช้', false],
    ];
@endphp

@if ($role instanceof \App\Enums\BackOfficeRole)
    @foreach ($modules as [$module, $icon, $label, $employeeCanView])
        @php($route = "back-office.{$module}.index")
        @if (($employeeCanView || $role !== \App\Enums\BackOfficeRole::Employee) && \Illuminate\Support\Facades\Route::has($route))
            <a href="{{ route($route) }}" @if (request()->routeIs("back-office.{$module}.*")) aria-current="page" @endif>
                <x-back-office-icon :name="$icon" /> {{ $label }}
            </a>
        @endif
    @endforeach
@endif
