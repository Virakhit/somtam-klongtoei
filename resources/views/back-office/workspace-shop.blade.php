@php
    $today = $period === 'today';
    $periodLabel = $today ? 'วันนี้' : 'เมื่อวาน';
    $statusCounts = array_count_values(array_column($preview['tables'], 'status'));
    $tableTotal = count($preview['tables']);
    $inUse = $tableTotal - ($statusCounts['available'] ?? 0);
    $occupancy = (int) round($inUse / $tableTotal * 100);
    $orderStatuses = [
        'checkout' => 'รอชำระ', 'preparing' => 'กำลังเตรียม', 'served' => 'เสิร์ฟแล้ว', 'paid' => 'ชำระแล้ว',
    ];
    $mostSold = max(array_column($preview['popular'], 1));
    $hourlyValues = array_column($preview['hourly'], 'value');
    $hourlyPeak = max($hourlyValues);
    $sparkline = implode(' ', array_map(
        fn ($index, $value) => (2 + 8 * $index).','.(40 - (int) round(34 * $value / $hourlyPeak)),
        array_keys($hourlyValues), $hourlyValues,
    ));
@endphp

<div class="workspace-heading">
    <div>
        <h1>ภาพรวม{{ $periodLabel }}</h1>
        <p>สรุปยอดขาย ออเดอร์ และสถานะโต๊ะของร้าน <span class="workspace-demo">ข้อมูลตัวอย่าง</span></p>
    </div>
    <details class="workspace-disclosure workspace-date">
        <summary class="workspace-control">
            <x-back-office-icon name="calendar" />
            {{ $periodLabel }} <span class="workspace-date__value">({{ $date->locale('th')->translatedFormat('j M Y') }})</span>
            <x-back-office-icon name="chevron" class="workspace-chevron" />
        </summary>
        <div class="workspace-disclosure__panel">
            <a href="{{ route('back-office.shop') }}" @if ($today) aria-current="page" @endif>วันนี้</a>
            <a href="{{ route('back-office.shop', ['period' => 'yesterday']) }}" @unless ($today) aria-current="page" @endunless>เมื่อวาน</a>
        </div>
    </details>
</div>

<div class="workspace-metrics">
    <x-dashboard-metric label="ยอดขาย{{ $periodLabel }}" icon="wallet">
        ฿{{ number_format($preview['sales']) }}
        <x-slot:foot>{{ $today ? '+'.$preview['salesChange'].'% จากเมื่อวาน' : 'รวมทั้งวัน' }}</x-slot:foot>
        <x-slot:visual>
            <svg class="workspace-metric__trend" viewBox="0 0 92 44" fill="none" aria-hidden="true">
                <polygon points="2,43 {{ $sparkline }} 90,43" fill="currentColor" opacity=".13" />
                <polyline points="{{ $sparkline }}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </x-slot:visual>
    </x-dashboard-metric>
    <x-dashboard-metric label="ออเดอร์รวม" icon="receipt" tone="red">
        {{ $preview['orderCount'] }} <small>รายการ</small>
        <x-slot:foot>{{ $today ? '+'.$preview['orderChange'].'% จากเมื่อวาน' : 'รวมทั้งวัน' }}</x-slot:foot>
    </x-dashboard-metric>
    <x-dashboard-metric label="โต๊ะที่ใช้งาน" icon="table" tone="gold">
        {{ $inUse }} <small>/ {{ $tableTotal }} โต๊ะ</small>
        <x-slot:foot>{{ $statusCounts['checkout'] ?? 0 }} โต๊ะรอชำระ</x-slot:foot>
        <x-slot:visual>
            <span class="workspace-metric__ring" style="--progress: {{ $occupancy }}%" role="img" aria-label="ใช้งาน {{ $occupancy }} เปอร์เซ็นต์"><span>{{ $occupancy }}%</span></span>
        </x-slot:visual>
    </x-dashboard-metric>
    <x-dashboard-metric label="คะแนนรีวิวเฉลี่ย" icon="star" tone="lilac" id="reviews">
        4.8 <small>/ 5</small>
        <x-slot:foot>จาก 128 รีวิว</x-slot:foot>
    </x-dashboard-metric>
</div>

@include('back-office.workspace-shortcuts')

<div class="workspace-grid workspace-grid--operations">
    <section class="workspace-panel" id="tables" aria-labelledby="tables-heading" data-table-panel>
        <header class="workspace-panel__header workspace-panel__header--tables">
            <div class="workspace-panel__title">
                <h2 id="tables-heading">สถานะโต๊ะ</h2>
                <span>ใช้งาน {{ $inUse }} / {{ $tableTotal }} โต๊ะ</span>
            </div>
            <div class="workspace-filters" role="group" aria-label="กรองสถานะโต๊ะ" hidden data-table-filters>
                <button type="button" data-status="all" aria-pressed="true">ทั้งหมด</button>
                @foreach ($preview['statuses'] as $status => $info)
                    <button type="button" data-status="{{ $status }}" aria-pressed="false">{{ $info['label'] }} ({{ $statusCounts[$status] ?? 0 }})</button>
                @endforeach
            </div>
        </header>
        <ul class="workspace-tables" data-tables>
            @foreach ($preview['tables'] as $table)
                @php($status = $preview['statuses'][$table['status']])
                <li class="workspace-table workspace-table--{{ $table['status'] }}" data-table-status="{{ $table['status'] }}">
                    <strong><x-back-office-icon :name="$status['icon']" /> {{ $table['number'] }}</strong>
                    <span>{{ $status['label'] }}</span>
                    @if ($table['amount'])
                        <b>฿{{ number_format($table['amount']) }}</b>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="workspace-table-footer">
            <button class="workspace-text-button" type="button" aria-expanded="false" hidden data-table-expand>ดูครบ {{ $tableTotal }} โต๊ะ</button>
            <span class="workspace-visually-hidden" aria-live="polite" data-table-result></span>
        </div>
    </section>

    <section class="workspace-panel" id="orders" aria-labelledby="orders-heading">
        <header class="workspace-panel__header">
            <h2 id="orders-heading">ออเดอร์ล่าสุด</h2>
            <span class="workspace-panel__meta">{{ $periodLabel }}</span>
        </header>
        <div class="workspace-table-scroll" role="region" aria-labelledby="orders-heading" tabindex="0">
            <table class="workspace-records workspace-records--orders">
                <thead>
                    <tr><th scope="col">โต๊ะ</th><th scope="col">ออเดอร์</th><th scope="col">ยอดรวม</th><th scope="col">สถานะ</th></tr>
                </thead>
                <tbody>
                    @foreach ($preview['orders'] as [$table, $number, $items, $amount, $status])
                        <tr>
                            <td><span class="workspace-pill workspace-pill--pink">{{ $table }}</span></td>
                            <td><div class="workspace-order-line"><strong>#{{ $number }}</strong><small title="{{ $items }}">{{ $items }}</small></div></td>
                            <td class="workspace-order-total">฿{{ number_format($amount) }}</td>
                            <td><span class="workspace-pill workspace-pill--{{ $status }}">{{ $orderStatuses[$status] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="workspace-grid workspace-grid--insights">
    <section class="workspace-panel" id="sales" aria-labelledby="sales-heading">
        <header class="workspace-panel__header">
            <h2 id="sales-heading">ยอดขายรายชั่วโมง</h2>
            <span class="workspace-panel__meta">บาท</span>
        </header>
        <x-dashboard-chart :items="$preview['hourly']" unit="บาท" :step="1000" class="workspace-chart--hourly" />
    </section>
    <section class="workspace-panel" id="popular" aria-labelledby="popular-heading">
        <header class="workspace-panel__header">
            <h2 id="popular-heading">เมนูขายดี{{ $periodLabel }}</h2>
            <span class="workspace-panel__meta">ตามจำนวนจาน</span>
        </header>
        <ol class="workspace-popular">
            @foreach ($preview['popular'] as [$dish, $count, $amount])
                <li>
                    <span class="workspace-popular__image" aria-hidden="true">
                        @if ($dish === 'ส้มตำไทย')
                            <img src="{{ asset('images/som-tam-thai.webp') }}" alt="" width="48" height="36" loading="lazy">
                        @else
                            <x-back-office-icon name="cutlery" />
                        @endif
                    </span>
                    <strong>{{ $dish }}</strong>
                    <span class="workspace-popular__count">ขาย {{ $count }} จาน
                        <span class="workspace-popular__track" aria-hidden="true"><span style="--fill: {{ $count / $mostSold * 100 }}%"></span></span>
                    </span>
                    <b>฿{{ number_format($amount) }}</b>
                </li>
            @endforeach
        </ol>
    </section>
</div>
