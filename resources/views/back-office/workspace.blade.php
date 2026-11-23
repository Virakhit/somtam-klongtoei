@php
    $shop = $role === App\Enums\BackOfficeRole::Shop;
    $title = $shop ? 'ภาพรวมร้าน' : 'ภาพรวมระบบ';
    if ($shop) {
        $reportDate = $date->toDateString();
        $reportUrl = route('back-office.reports.index', ['from' => $reportDate, 'to' => $reportDate]);
        $links = [
            ['โต๊ะและสถานะ', 'table', route('back-office.tables.index')],
            ['ออเดอร์', 'receipt', route('back-office.orders.index')],
            ['ยอดขาย', 'chart', $reportUrl],
            ['เมนูขายดี', 'cutlery', $reportUrl.'#reports-popular'],
            ['รีวิวลูกค้า', 'star', route('back-office.reviews.index')],
        ];
    }
@endphp

<x-back-office-workspace :title="$title" :dashboard-current="true">
    @if ($shop)
        <x-slot:dashboardNavigation>
            @foreach ($links as [$label, $icon, $url])
                <a href="{{ $url }}">
                    <x-back-office-icon :name="$icon" /> {{ $label }}
                </a>
            @endforeach
        </x-slot:dashboardNavigation>
    @endif

    @can('view-system-alerts')
        <section class="workspace-panel" aria-labelledby="system-alerts-heading" data-system-alerts>
            <header class="workspace-panel__header">
                <h2 id="system-alerts-heading"><a href="{{ route('back-office.system-alerts.index', absolute: false) }}">แจ้งเตือนข้อผิดพลาดของระบบ</a></h2>
            </header>
            <p class="workspace-panel__meta" role="status" data-latest-error></p>
        </section>
        <script src="{{ asset('js/system-error-alerts.js') }}" defer></script>
    @endcan

    @include($shop ? 'back-office.workspace-shop' : 'back-office.workspace-admin')
</x-back-office-workspace>
