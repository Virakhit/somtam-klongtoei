@php
    $today = $period === 'today';
    $periodLabel = $today ? 'วันนี้' : 'เมื่อวาน';
    $reportDate = $date->toDateString();
    $reportUrl = route('back-office.reports.index', ['from' => $reportDate, 'to' => $reportDate]);
    $statusCounts = array_count_values(array_column($preview['tables'], 'status'));
    $tableTotal = count($preview['tables']);
    $inUse = $tableTotal - ($statusCounts['available'] ?? 0);
    $orderStatuses = [
        'checkout' => 'รอชำระ',
        'preparing' => 'กำลังเตรียม',
        'served' => 'เสิร์ฟแล้ว',
        'paid' => 'ชำระแล้ว',
    ];
@endphp

<header class="overview-heading">
    <div>
        <h1>ภาพรวมร้าน</h1>
        <p>จัดการโต๊ะ ออเดอร์ และการชำระเงิน</p>
    </div>
</header>

@include('back-office.workspace-shortcuts', [
    'leadRoute' => 'back-office.tables.index',
    'leadLabel' => 'จัดการโต๊ะและ QR',
    'leadIcon' => 'table',
    'leadDescription' => 'ดูโต๊ะว่าง เปิดรอบ และแสดง QR สั่งอาหาร',
    'actions' => [
        ['back-office.orders.index', 'ออเดอร์', 'receipt', 'ดูและรับออเดอร์'],
        ['back-office.payments.index', 'คิดเงิน', 'wallet', 'ตรวจยอดชำระและปิดรอบ'],
        ['back-office.kitchen.index', 'จอครัว', 'kitchen', 'ติดตามคิวอาหาร'],
    ],
])

@include('back-office.workspace-alerts')

<section class="overview-section overview-snapshot" aria-labelledby="snapshot-heading">
    <header class="overview-section__head overview-snapshot__head">
        <div>
            <h2 id="snapshot-heading">ภาพรวม{{ $periodLabel }}</h2>
            <p><time datetime="{{ $reportDate }}">{{ $date->locale('th')->translatedFormat('j M Y') }}</time> <span class="overview-sample">ข้อมูลตัวอย่าง</span></p>
        </div>
        <nav class="overview-filters" aria-label="ช่วงเวลาภาพรวมร้าน">
            <a href="{{ route('back-office.shop') }}#snapshot-heading" @if ($today) aria-current="page" @endif>วันนี้</a>
            <a href="{{ route('back-office.shop', ['period' => 'yesterday']) }}#snapshot-heading" @unless ($today) aria-current="page" @endunless>เมื่อวาน</a>
        </nav>
    </header>

    <dl class="overview-metrics">
        <x-dashboard-metric label="ยอดขาย" icon="wallet" :note="$today ? '+'.$preview['salesChange'].'% จากเมื่อวาน' : null">฿{{ number_format($preview['sales']) }}</x-dashboard-metric>
        <x-dashboard-metric label="ออเดอร์รวม" icon="receipt" class="overview-metric--orders" :note="$today ? '+'.$preview['orderChange'].'% จากเมื่อวาน' : null">{{ number_format($preview['orderCount']) }} รายการ</x-dashboard-metric>
        <x-dashboard-metric label="โต๊ะที่ใช้งาน" icon="table" class="overview-metric--tables" :note="($statusCounts['checkout'] ?? 0).' โต๊ะรอชำระ'">{{ $inUse }} / {{ $tableTotal }} โต๊ะ</x-dashboard-metric>
        <x-dashboard-metric label="คะแนนรีวิวเฉลี่ย" icon="star" class="overview-metric--reviews" note="จาก 128 รีวิว">4.8 / 5</x-dashboard-metric>
    </dl>

    <div class="overview-columns">
        <section class="overview-panel" id="tables" aria-labelledby="tables-heading" data-table-panel>
            <header class="overview-section__head">
                <div>
                    <h3 id="tables-heading">สถานะโต๊ะ</h3>
                    <p>ใช้งาน {{ $inUse }} จาก {{ $tableTotal }} โต๊ะ</p>
                </div>
                <a class="overview-text-link" href="{{ route('back-office.tables.index') }}">ดูโต๊ะจริง <x-back-office-icon name="arrow-right" /></a>
            </header>
            <div class="overview-filters overview-filters--tables" role="group" aria-label="กรองสถานะโต๊ะ" hidden data-table-filters>
                <button type="button" data-status="all" aria-controls="dashboard-tables" aria-pressed="true">ทั้งหมด</button>
                @foreach ($preview['statuses'] as $status => $info)
                    <button type="button" data-status="{{ $status }}" aria-controls="dashboard-tables" aria-pressed="false">{{ $info['label'] }} ({{ $statusCounts[$status] ?? 0 }})</button>
                @endforeach
            </div>
            <ul class="overview-tables" id="dashboard-tables">
                @foreach ($preview['tables'] as $table)
                    @php($status = $preview['statuses'][$table['status']])
                    <li class="overview-table overview-table--{{ $table['status'] }}" data-table-status="{{ $table['status'] }}">
                        <strong>{{ $table['number'] }}</strong>
                        <span>{{ $status['label'] }}</span>
                        @if ($table['amount'])
                            <small>฿{{ number_format($table['amount']) }}</small>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="overview-empty" hidden data-table-empty>ไม่พบโต๊ะในสถานะนี้</p>
            <button class="overview-button overview-button--secondary" type="button" aria-controls="dashboard-tables" aria-expanded="false" hidden data-table-expand>ดูครบ {{ $tableTotal }} โต๊ะ</button>
            <span class="workspace-visually-hidden" aria-live="polite" data-table-result></span>
        </section>

        <section class="overview-panel" id="orders" aria-labelledby="orders-heading">
            <header class="overview-section__head">
                <h3 id="orders-heading">ออเดอร์ล่าสุด</h3>
                <a class="overview-text-link" href="{{ route('back-office.orders.index') }}">ดูออเดอร์จริง <x-back-office-icon name="arrow-right" /></a>
            </header>
            @if ($preview['orders'])
                <table class="overview-records overview-records--orders">
                    <thead><tr><th scope="col">ออเดอร์ / โต๊ะ</th><th scope="col">สถานะ</th><th scope="col" class="overview-amount">ยอดรวม</th></tr></thead>
                    <tbody>
                        @foreach ($preview['orders'] as [$table, $number, $items, $amount, $status])
                            <tr>
                                <td><strong>#{{ $number }}<span class="overview-order-table">โต๊ะ {{ $table }}</span></strong><small>{{ $items }}</small></td>
                                <td><span class="overview-status overview-status--{{ $status }}">{{ $orderStatuses[$status] ?? $status }}</span></td>
                                <td class="overview-amount">฿{{ number_format($amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="overview-empty">ยังไม่มีออเดอร์ในช่วงเวลานี้</p>
            @endif
        </section>
    </div>

    <div class="overview-columns">
        <section class="overview-panel" id="sales" aria-labelledby="sales-heading">
            <header class="overview-section__head">
                <div>
                    <h3 id="sales-heading">ยอดขายรายชั่วโมง</h3>
                    <p>บาท</p>
                </div>
                <a class="overview-text-link" href="{{ $reportUrl }}">ดูรายงานยอดขายจริง <x-back-office-icon name="arrow-right" /></a>
            </header>
            <x-dashboard-chart :items="$preview['hourly']" unit="บาท" :step="1000" class="overview-chart--hourly" />
        </section>

        <section class="overview-panel" id="popular" aria-labelledby="popular-heading">
            <header class="overview-section__head">
                <div>
                    <h3 id="popular-heading">เมนูขายดี</h3>
                    <p>เรียงตามจำนวนจาน</p>
                </div>
                <a class="overview-text-link" href="{{ $reportUrl }}#reports-popular">ดูเมนูขายดีจริง <x-back-office-icon name="arrow-right" /></a>
            </header>
            <ol class="overview-popular">
                @foreach ($preview['popular'] as [$dish, $count, $amount])
                    <li>
                        <span class="overview-popular__rank" aria-hidden="true">{{ $loop->iteration }}</span>
                        <strong>{{ $dish }}</strong>
                        <span>{{ number_format($count) }} จาน</span>
                        <span class="overview-amount">฿{{ number_format($amount) }}</span>
                    </li>
                @endforeach
            </ol>
            <a class="overview-text-link overview-review-link" id="reviews" href="{{ route('back-office.reviews.index') }}">
                <x-back-office-icon name="star" /> อ่านรีวิวลูกค้า <x-back-office-icon name="arrow-right" />
            </a>
        </section>
    </div>
</section>
