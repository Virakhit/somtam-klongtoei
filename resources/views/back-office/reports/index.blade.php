<x-back-office-workspace title="รายงานยอดขาย">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-reports.css') }}">
        <script src="{{ asset('js/back-office-reports.js') }}" defer></script>
    </x-slot:head>

    @php
        $dates = $period->query();
        $dateErrors = $errors->getBag('reports');
        $fields = ['from' => 'วันที่เริ่มต้น', 'to' => 'วันที่สิ้นสุด'];
        $today = \Carbon\CarbonImmutable::today($period::TIMEZONE);
        $lastDate = $today->toDateString();
        $presets = [
            'วันนี้' => ['from' => $lastDate, 'to' => $lastDate],
            '7 วันล่าสุด' => ['from' => $today->subDays(6)->toDateString(), 'to' => $lastDate],
            'เดือนนี้' => ['from' => $today->startOfMonth()->toDateString(), 'to' => $lastDate],
        ];
        $activePreset = $dateErrors->any() ? false : array_search($dates, $presets, true);
    @endphp

    <div class="reports-page">
        <h1>รายงานยอดขาย</h1>

        <section class="reports-panel reports-filters" aria-labelledby="reports-filters-heading" data-reports-filters>
            <header class="reports-filter-heading">
                <h2 id="reports-filters-heading">ช่วงวันที่</h2>
                <p class="reports-note">อิงวันยืนยันชำระตามเวลาไทย (Asia/Bangkok)</p>
            </header>

            @if ($dateErrors->any())
                <div class="reports-state reports-state--error" role="alert" tabindex="-1" aria-labelledby="reports-error-heading" data-reports-errors>
                    <h3 id="reports-error-heading">ตรวจสอบช่วงวันที่อีกครั้ง</h3>
                    <ul>
                        @foreach ($fields as $field => $label)
                            @if ($dateErrors->has($field))
                                <li><a href="#reports-{{ $field }}">{{ $dateErrors->first($field) }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            <nav class="reports-presets" aria-label="ช่วงวันที่ลัด">
                @foreach ($presets as $label => $preset)
                    <a class="reports-preset" href="{{ route('back-office.reports.index', $preset) }}"
                        @if ($activePreset === $label) aria-current="true" @endif data-reports-preset>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <form class="reports-filter" method="get" action="{{ route('back-office.reports.index') }}">
                @foreach ($fields as $field => $label)
                    @php($date = $dateErrors->any() ? old($field) : $dates[$field])

                    <div class="reports-field">
                        <label for="reports-{{ $field }}">{{ $label }}</label>
                        <input id="reports-{{ $field }}" type="date" name="{{ $field }}" value="{{ is_string($date) ? $date : '' }}"
                            @error($field, 'reports') aria-invalid="true" aria-describedby="reports-{{ $field }}-error" @enderror>
                        @error($field, 'reports')
                            <p class="reports-error" id="reports-{{ $field }}-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <button type="submit" class="reports-button" data-reports-apply>ดูรายงาน</button>
            </form>
            @if (! $dateErrors->any() && $report !== null)
                <p class="reports-note reports-draft" data-reports-draft hidden>กด “ดูรายงาน” เพื่ออัปเดตยอดและ CSV ตามช่วงวันที่ที่แก้ไข</p>
            @endif
            <p class="workspace-visually-hidden" role="status" data-reports-status></p>
        </section>

        @if (! $dateErrors->any() && $report === null)
            <section class="reports-panel reports-state" aria-labelledby="reports-unavailable">
                <h2 id="reports-unavailable">ข้อมูลสำหรับรายงานยังไม่พร้อมใช้งาน</h2>
                <p class="reports-note">ลองเปิดรายงานอีกครั้งภายหลัง</p>
            </section>
        @elseif (! $dateErrors->any())
            <section class="reports-panel reports-summary" aria-labelledby="reports-summary-heading">
                <header class="reports-summary-heading">
                    <div>
                        <h2 id="reports-summary-heading">สรุปยอดขาย</h2>
                        <p class="reports-note reports-applied-range" id="reports-applied-range">
                            <span class="workspace-visually-hidden">ช่วงวันที่ในรายงาน</span>
                            <time datetime="{{ $dates['from'] }}">{{ $period->start->locale('th')->isoFormat('D MMM YYYY') }}</time>
                            @if ($dates['from'] !== $dates['to'])
                                ถึง <time datetime="{{ $dates['to'] }}">{{ $period->end->locale('th')->isoFormat('D MMM YYYY') }}</time>
                            @endif
                        </p>
                    </div>
                    <a class="reports-button reports-button--secondary" href="{{ route('back-office.reports.export', $dates) }}"
                        aria-describedby="reports-applied-range">
                        <x-back-office-icon name="download" /> ดาวน์โหลด CSV
                    </a>
                </header>

                <dl class="reports-metrics">
                    <div>
                        <dt>ยอดขายสุทธิ</dt>
                        <dd class="reports-sales">{{ $report->netBaht(groupThousands: true) }} <span>บาท</span></dd>
                    </div>
                    <div>
                        <dt>รอบที่ยืนยันชำระ</dt>
                        <dd class="reports-sessions">{{ number_format($report->confirmedSessions) }} <span>รอบโต๊ะ</span></dd>
                    </div>
                </dl>
                <p class="reports-note reports-sales-definition">ยอดสุทธิรวมหลังหักส่วนลดของรอบที่ยืนยันชำระแล้ว</p>

                @if ($report->confirmedSessions === 0)
                    <p class="reports-state reports-state--inline">
                        <x-back-office-icon name="info" />
                        <span>ไม่มีรอบที่ยืนยันชำระในช่วงวันที่เลือก ลองเลือกช่วงอื่นด้านบน</span>
                    </p>
                @endif
            </section>

            <section class="reports-panel reports-ranking" aria-labelledby="reports-popular">
                <header class="reports-ranking-heading">
                    <h2 id="reports-popular">เมนูขายดี</h2>
                    <p class="reports-note" id="reports-ranking-description">{{ $report::RANKING_DESCRIPTION }}</p>
                </header>

                @if ($report->menuItems === [])
                    <p class="reports-state reports-state--inline">ไม่มีรายการเมนูในช่วงวันที่เลือก</p>
                @else
                    @php($highestQuantity = max(1, $report->menuItems[0]['quantity']))

                    <table class="reports-table" aria-labelledby="reports-popular" aria-describedby="reports-ranking-description">
                        <thead>
                            <tr>
                                <th scope="col">อันดับ</th>
                                <th scope="col">เมนู</th>
                                <th scope="col">จำนวนที่ขาย <span>(หน่วย)</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report->menuItems as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <th scope="row">{{ $item['name'] }}</th>
                                    <td>
                                        {{ number_format($item['quantity']) }}
                                        <span class="reports-rank-bar" style="--reports-rank-width: {{ 100 * $item['quantity'] / $highestQuantity }}%" aria-hidden="true"></span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @endif
    </div>
</x-back-office-workspace>
