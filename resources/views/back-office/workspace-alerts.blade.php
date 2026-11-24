@can('view-system-alerts')
    <section class="overview-alert" aria-labelledby="system-alerts-heading" data-system-alerts>
        <div class="overview-alert__icon"><x-back-office-icon name="alert" /></div>
        <div>
            <h{{ $alertHeadingLevel ?? 2 }} id="system-alerts-heading">แจ้งเตือนข้อผิดพลาดของระบบ</h{{ $alertHeadingLevel ?? 2 }}>
            <p role="status" data-latest-error>เปิดรายการเพื่อดูการแจ้งเตือนล่าสุด</p>
        </div>
        <a class="overview-button overview-button--secondary" href="{{ route('back-office.system-alerts.index', absolute: false) }}">
            ดูการแจ้งเตือน <x-back-office-icon name="arrow-right" />
        </a>
    </section>
@endcan
