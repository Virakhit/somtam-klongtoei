<x-back-office-workspace title="รายงานยอดขาย">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-reports.css') }}">
    </x-slot:head>

    @php($dates = $period->query())
    @php($invalidRange = $errors->getBag('reports')->any())

    <div class="reports-page">
        <header class="workspace-heading reports-heading">
            <div>
                <h1>รายงานยอดขาย</h1>
                <p>ดูยอดที่ยืนยันแล้วและเมนูขายดีตามช่วงวันที่</p>
            </div>
            @if ($report !== null && ! $invalidRange)
                <a class="reports-button reports-button--secondary" href="{{ route('back-office.reports.export', $dates) }}">
                    <x-back-office-icon name="download" /> ดาวน์โหลด CSV
                </a>
            @endif
        </header>

        <form class="workspace-panel reports-panel reports-filter" method="get" action="{{ route('back-office.reports.index') }}">
            @foreach (['from' => 'วันที่เริ่มต้น', 'to' => 'วันที่สิ้นสุด'] as $field => $label)
                @php($date = $invalidRange ? old($field) : $dates[$field])

                <div class="reports-field">
                    <label for="reports-{{ $field }}">{{ $label }}</label>
                    <input id="reports-{{ $field }}" type="date" name="{{ $field }}" value="{{ is_string($date) ? $date : '' }}"
                        @error($field, 'reports') aria-invalid="true" aria-describedby="reports-{{ $field }}-error" @enderror>
                    @error($field, 'reports')
                        <span class="reports-error" id="reports-{{ $field }}-error">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach

            <button type="submit" class="reports-button">ดูรายงาน</button>
        </form>

        @if (! $invalidRange && $report === null)
            <p class="workspace-panel reports-panel reports-note">ข้อมูลสำหรับรายงานยังไม่พร้อมใช้งาน</p>
        @elseif (! $invalidRange)
            <p class="reports-note">
                <time datetime="{{ $dates['from'] }}">{{ $period->start->locale('th')->isoFormat('D MMM YYYY') }}</time>
                @if ($dates['from'] !== $dates['to'])
                    ถึง <time datetime="{{ $dates['to'] }}">{{ $period->end->locale('th')->isoFormat('D MMM YYYY') }}</time>
                @endif
                · อ้างอิงเวลายืนยันชำระตามเวลาไทย (Asia/Bangkok)
            </p>

            <section class="reports-metrics" aria-label="สรุปยอดขาย">
                <div class="workspace-panel reports-panel">
                    <h2><x-back-office-icon name="wallet" /> ยอดขายสุทธิ</h2>
                    <p class="reports-value">{{ $report->netBaht(groupThousands: true) }} <span>บาท</span></p>
                    <p class="reports-note">รวมยอดหลังหักส่วนลดจากรายการที่ยืนยันชำระแล้ว</p>
                </div>
                <div class="workspace-panel reports-panel">
                    <h2><x-back-office-icon name="receipt" /> รอบที่ยืนยันชำระ</h2>
                    <p class="reports-value">{{ number_format($report->confirmedSessions) }} <span>รอบโต๊ะ</span></p>
                </div>
            </section>

            @if ($report->confirmedSessions === 0)
                <p class="reports-note">ไม่มีรอบที่ยืนยันชำระในช่วงวันที่เลือก</p>
            @endif

            <section class="workspace-panel reports-panel" aria-labelledby="reports-popular">
                <h2 id="reports-popular">เมนูขายดี</h2>
                <p class="reports-note" id="reports-ranking">
                    {{ $report::RANKING_DESCRIPTION }}
                </p>

                @if ($report->menuItems === [])
                    <p class="reports-empty">ไม่มีรายการเมนูในช่วงวันที่เลือก</p>
                @else
                    <table class="workspace-data-table reports-table" aria-labelledby="reports-popular" aria-describedby="reports-ranking">
                        <thead>
                            <tr>
                                <th scope="col">อันดับ</th>
                                <th scope="col">เมนู</th>
                                <th scope="col" class="workspace-number">จำนวนที่ขาย</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report->menuItems as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <th scope="row">{{ $item['name'] }}</th>
                                    <td class="workspace-number">{{ number_format($item['quantity']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @endif
    </div>
</x-back-office-workspace>
