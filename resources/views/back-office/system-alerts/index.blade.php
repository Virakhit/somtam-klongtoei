@php
    use App\Enums\SystemErrorCategory;

    $categories = [
        SystemErrorCategory::Orders->label() => [route('back-office.orders.index', absolute: false), 'ตรวจรายการออเดอร์'],
        SystemErrorCategory::Payments->label() => [route('back-office.payments.index', absolute: false), 'ตรวจรายการชำระเงิน'],
        SystemErrorCategory::Application->label() => null,
    ];
    $total = $alerts?->count() ?? 0;
    $endpoint = route('back-office.system-alerts.index', absolute: false);
    $dashboard = route(auth()->user()->back_office_role->dashboardRoute(), absolute: false);
    $checkedAt = $alerts === null ? null : now('Asia/Bangkok');
@endphp

<x-back-office-workspace title="แจ้งเตือนข้อผิดพลาดของระบบ">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-system-alerts.css') }}">
        <script src="{{ asset('js/system-error-alerts.js') }}" defer></script>
    </x-slot:head>

    <div class="alerts-page" data-alerts-page data-endpoint="{{ $endpoint }}" data-loaded="{{ $alerts === null ? 'false' : 'true' }}">
        <header class="alerts-heading">
            <div>
                <h1 id="system-alerts-heading">แจ้งเตือนข้อผิดพลาดของระบบ</h1>
                <p>แสดงเวลาที่พบข้อผิดพลาดล่าสุดของแต่ละประเภท</p>
            </div>

            <form class="alerts-refresh" method="get" action="{{ $endpoint }}" data-alerts-refresh>
                <button class="alerts-button alerts-button--primary" type="submit" data-alerts-update>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 7v5h-5M20 12a8 8 0 1 0-2 5.3"/>
                    </svg>
                    <span data-alerts-update-label>อัปเดตรายการ</span>
                </button>
                <p class="alerts-refresh-time" data-alerts-checked @if ($alerts === null) hidden @endif>
                    ตรวจล่าสุด <time data-alerts-checked-time @if ($checkedAt) datetime="{{ $checkedAt->toIso8601String() }}" @endif>{{ $checkedAt?->format('d/m/Y H:i:s') }}</time> (เวลาไทย)
                </p>
            </form>
        </header>

        <p class="alerts-feedback" data-alerts-feedback hidden></p>

        <section class="alerts-list" aria-labelledby="alerts-list-heading">
            <div class="alerts-list-header">
                <div>
                    <h2 id="alerts-list-heading" tabindex="-1">รายการแจ้งเตือน</h2>
                    <p class="alerts-count" data-alerts-count>@if ($alerts !== null) {{ $total }} รายการ @endif</p>
                </div>
                <div class="alerts-filters" data-alerts-filters hidden>
                    <div>
                        <label for="alerts-category">ประเภทปัญหา</label>
                        <select id="alerts-category" data-alerts-category>
                            <option value="">ทุกประเภท</option>
                            @foreach ($categories as $category => $action)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="alerts-sort">เรียงตามเวลา</label>
                        <select id="alerts-sort" data-alerts-sort>
                            <option value="newest">ล่าสุดก่อน</option>
                            <option value="oldest">เก่าสุดก่อน</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="alerts-table-wrap" data-alerts-table @if ($total === 0) hidden @endif>
                <table class="alerts-table" role="table" aria-label="รายการแจ้งเตือนข้อผิดพลาด">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">ประเภท</th>
                            <th scope="col" role="columnheader">พบล่าสุด (เวลาไทย)</th>
                            <th scope="col" role="columnheader">ตรวจต่อ</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup" data-alerts-rows>
                        @foreach ($alerts ?? [] as $alert)
                            @include('back-office.system-alerts.row', ['alert' => $alert, 'action' => $categories[$alert['category']] ?? null])
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="alerts-state" data-alerts-state="empty" @if ($alerts === null || $total > 0) hidden @endif>
                <span class="alerts-state-icon" aria-hidden="true"><x-back-office-icon name="info" /></span>
                <div>
                    <h3>ยังไม่มีข้อผิดพลาดของระบบ</h3>
                    <p>เมื่อระบบบันทึกข้อผิดพลาด ประเภทและเวลาที่พบจะแสดงที่นี่</p>
                </div>
            </div>

            <div class="alerts-state" data-alerts-state="filtered" hidden>
                <span class="alerts-state-icon" aria-hidden="true"><x-back-office-icon name="info" /></span>
                <div>
                    <h3>ไม่พบรายการในประเภทนี้</h3>
                    <button class="alerts-button alerts-button--secondary" type="button" data-alerts-reset>ดูทุกประเภท</button>
                </div>
            </div>

            <div class="alerts-state alerts-state--problem" data-alerts-state="unavailable" @if ($alerts !== null) hidden @endif>
                <span class="alerts-state-icon" aria-hidden="true"><x-back-office-icon name="info" /></span>
                <div>
                    <h3>อ่านรายการแจ้งเตือนไม่ได้ในขณะนี้</h3>
                    <p>กดอัปเดตรายการเพื่อลองอีกครั้ง</p>
                </div>
            </div>

            <div class="alerts-state alerts-state--problem" data-alerts-state="restricted" hidden>
                <span class="alerts-state-icon" aria-hidden="true"><x-back-office-icon name="lock" /></span>
                <div>
                    <h3>เปิดรายการแจ้งเตือนต่อไม่ได้</h3>
                    <p data-alerts-restricted-reason></p>
                    <a class="alerts-button alerts-button--secondary" href="{{ $dashboard }}">กลับหน้าหลังร้าน</a>
                </div>
            </div>

            <nav class="alerts-pagination" aria-label="หน้ารายการแจ้งเตือน" data-alerts-pagination hidden>
                <p data-alerts-page-number tabindex="-1"></p>
                <div>
                    <button class="alerts-button alerts-button--secondary" type="button" data-alerts-previous>ก่อนหน้า</button>
                    <button class="alerts-button alerts-button--secondary" type="button" data-alerts-next>ถัดไป</button>
                </div>
            </nav>
        </section>

        <p class="alerts-visually-hidden" role="status" aria-atomic="true" data-alerts-announcement></p>

        <template data-alerts-row-template>
            <table><tbody>@include('back-office.system-alerts.row', ['alert' => null, 'action' => null])</tbody></table>
        </template>
        @foreach ($categories as $category => $action)
            @if ($action)
                <template data-alerts-action="{{ $category }}">
                    @include('back-office.system-alerts.action', ['action' => $action])
                </template>
            @endif
        @endforeach
    </div>
</x-back-office-workspace>
