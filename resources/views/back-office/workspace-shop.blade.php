@php
    $today = $period === 'today';
    $periodLabel = $today ? 'วันนี้' : 'เมื่อวาน';
    $reportDate = $date->toDateString();
    $reportUrl = route('back-office.reports.index', ['from' => $reportDate, 'to' => $reportDate]);
    $statusCounts = array_count_values(array_column($dashboard['tables'], 'status'));
    $tableTotal = count($dashboard['tables']);
    $inUse = $tableTotal - ($statusCounts['available'] ?? 0);
    $tableStatuses = [
        'available' => 'ว่าง',
        'occupied' => 'ใช้งาน',
        'checkout' => 'รอชำระ',
        'paid' => 'ชำระแล้ว · รอเสิร์ฟ',
    ];
    $report = $dashboard['report'];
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
            <p><time datetime="{{ $reportDate }}">{{ $date->locale('th')->translatedFormat('j M Y') }}</time></p>
        </div>
        <nav class="overview-filters" aria-label="ช่วงเวลาภาพรวมร้าน">
            <a href="{{ route('back-office.shop') }}#snapshot-heading" @if ($today) aria-current="page" @endif>วันนี้</a>
            <a href="{{ route('back-office.shop', ['period' => 'yesterday']) }}#snapshot-heading" @unless ($today) aria-current="page" @endunless>เมื่อวาน</a>
        </nav>
    </header>

    <dl class="overview-metrics">
        <x-dashboard-metric label="ยอดขายสุทธิ" icon="wallet" :note="$report ? number_format($report->confirmedSessions).' รอบที่ยืนยันชำระ' : null">{{ $report ? '฿'.$report->netBaht(groupThousands: true) : 'ข้อมูลยังไม่พร้อม' }}</x-dashboard-metric>
        <x-dashboard-metric label="ออเดอร์รวม" icon="receipt" class="overview-metric--orders">{{ number_format($dashboard['orderCount']) }} รายการ</x-dashboard-metric>
        <x-dashboard-metric label="โต๊ะที่ใช้งานตอนนี้" icon="table" class="overview-metric--tables" :note="($statusCounts['checkout'] ?? 0).' โต๊ะรอชำระ'">{{ $inUse }} / {{ $tableTotal }} โต๊ะ</x-dashboard-metric>
        <x-dashboard-metric label="คะแนนรีวิวเฉลี่ย" icon="star" class="overview-metric--reviews" :note="number_format($dashboard['reviewCount']).' รีวิว'">
            {{ $dashboard['averageRating'] === null ? 'ยังไม่มีรีวิว' : number_format($dashboard['averageRating'], 1).' / 5' }}
        </x-dashboard-metric>
    </dl>

    <div class="overview-columns">
        <section class="overview-panel" id="tables" aria-labelledby="tables-heading" data-table-panel>
            <header class="overview-section__head">
                <div>
                    <h3 id="tables-heading">สถานะโต๊ะตอนนี้</h3>
                    <p>ใช้งาน {{ $inUse }} จาก {{ $tableTotal }} โต๊ะ</p>
                </div>
                <a class="overview-text-link" href="{{ route('back-office.tables.index') }}">ดูโต๊ะทั้งหมด <x-back-office-icon name="arrow-right" /></a>
            </header>
            <div class="overview-filters overview-filters--tables" role="group" aria-label="กรองสถานะโต๊ะ" hidden data-table-filters>
                <button type="button" data-status="all" aria-controls="dashboard-tables" aria-pressed="true">ทั้งหมด</button>
                @foreach ($tableStatuses as $status => $label)
                    <button type="button" data-status="{{ $status }}" aria-controls="dashboard-tables" aria-pressed="false">{{ $label }} ({{ $statusCounts[$status] ?? 0 }})</button>
                @endforeach
            </div>
            <ul class="overview-tables" id="dashboard-tables">
                @foreach ($dashboard['tables'] as $table)
                    <li class="overview-table overview-table--{{ $table['status'] }}" data-table-status="{{ $table['status'] }}">
                        <strong>{{ $table['name'] }}</strong>
                        <span>{{ $tableStatuses[$table['status']] }}</span>
                        @if ($table['paidSatang'] !== null)
                            <small>฿{{ \App\Services\Payments\CheckoutQuote::baht($table['paidSatang']) }}</small>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($tableTotal === 0)
                <p class="overview-empty">ยังไม่มีโต๊ะ</p>
            @else
                <p class="overview-empty" hidden data-table-empty>ไม่พบโต๊ะในสถานะนี้</p>
            @endif
            <button class="overview-button overview-button--secondary" type="button" aria-controls="dashboard-tables" aria-expanded="false" hidden data-table-expand>ดูครบ {{ $tableTotal }} โต๊ะ</button>
            <span class="workspace-visually-hidden" aria-live="polite" data-table-result></span>
        </section>

        <section class="overview-panel" id="queue" aria-labelledby="queue-heading">
            <header class="overview-section__head">
                <h3 id="queue-heading">คิวอาหารตอนนี้</h3>
                <a class="overview-text-link" href="{{ route('back-office.kitchen.index') }}">เปิดจอครัว <x-back-office-icon name="arrow-right" /></a>
            </header>
            @include('back-office.workspace-shop-orders', ['orders' => $dashboard['queue'], 'queue' => true, 'empty' => 'ไม่มีอาหารค้างในคิว'])

            <header class="overview-section__head overview-order-history" id="orders">
                <h3>ออเดอร์ล่าสุด{{ $periodLabel }}</h3>
                <a class="overview-text-link" href="{{ route('back-office.orders.index') }}">ดูออเดอร์ทั้งหมด <x-back-office-icon name="arrow-right" /></a>
            </header>
            @include('back-office.workspace-shop-orders', ['orders' => $dashboard['orders'], 'queue' => false, 'empty' => 'ยังไม่มีออเดอร์ในช่วงเวลานี้'])
        </section>
    </div>

    <div class="overview-columns">
        <section class="overview-panel" id="sales" aria-labelledby="sales-heading">
            <header class="overview-section__head">
                <div>
                    <h3 id="sales-heading">ยอดขายรายชั่วโมง</h3>
                    <p>บาท</p>
                </div>
                <a class="overview-text-link" href="{{ $reportUrl }}">ดูรายงานยอดขาย <x-back-office-icon name="arrow-right" /></a>
            </header>
            @if ($report?->confirmedSessions > 0)
                <x-dashboard-chart :items="$dashboard['hourly']" unit="บาท" :decimals="2" class="overview-chart--hourly" />
            @else
                <p class="overview-empty">{{ $report ? 'ไม่มีรอบที่ยืนยันชำระในช่วงวันที่เลือก' : 'ข้อมูลยอดขายยังไม่พร้อม' }}</p>
            @endif
        </section>

        <section class="overview-panel" id="popular" aria-labelledby="popular-heading">
            <header class="overview-section__head">
                <div>
                    <h3 id="popular-heading">เมนูขายดี</h3>
                    <p>เรียงตามจำนวนจาน</p>
                </div>
                <a class="overview-text-link" href="{{ $reportUrl }}#reports-popular">ดูอันดับเมนูทั้งหมด <x-back-office-icon name="arrow-right" /></a>
            </header>
            @if ($dashboard['popular'])
                <ol class="overview-popular">
                @foreach ($dashboard['popular'] as $dish)
                    <li>
                        <span class="overview-popular__rank" aria-hidden="true">{{ $loop->iteration }}</span>
                        <strong>{{ $dish['name'] }}</strong>
                        <span>{{ number_format($dish['quantity']) }} จาน</span>
                    </li>
                @endforeach
                </ol>
            @else
                <p class="overview-empty">ไม่มีรายการเมนูในช่วงวันที่เลือก</p>
            @endif
            <a class="overview-text-link overview-review-link" id="reviews" href="{{ route('back-office.reviews.index') }}">
                <x-back-office-icon name="star" /> อ่านรีวิวลูกค้า <x-back-office-icon name="arrow-right" />
            </a>
        </section>
    </div>
</section>
