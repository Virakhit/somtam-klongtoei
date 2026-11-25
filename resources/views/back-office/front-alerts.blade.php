<span id="front-alerts-live" class="workspace-visually-hidden" role="status" aria-atomic="true" data-alert-summary></span>
<details class="workspace-disclosure front-alerts" data-front-alerts
    data-feed="{{ route('back-office.front-alerts.index', absolute: false) }}"
    data-csrf="{{ csrf_token() }}">
    <summary class="workspace-control front-alerts__trigger" aria-label="แจ้งเตือนหน้าร้าน" aria-describedby="front-alerts-live">
        <x-back-office-icon name="alert" />
        <span class="front-alerts__label">แจ้งเตือนหน้าร้าน</span>
        <span class="front-alerts__compact">แจ้งเตือน</span>
        <span class="front-alerts__badge" data-alert-count aria-hidden="true" hidden></span>
    </summary>
    <div class="front-alerts__panel">
        <h2>แจ้งเตือนหน้าร้าน</h2>
        <p data-alert-note role="status" aria-atomic="true">กำลังโหลดแจ้งเตือน…</p>
        <button type="button" class="front-alerts__retry" data-alert-retry hidden>ลองโหลดอีกครั้ง</button>

        <section aria-labelledby="front-alerts-call-title">
            <h3 id="front-alerts-call-title" tabindex="-1">โต๊ะเรียกพนักงาน <span data-call-count></span></h3>
            <p data-alert-calls-empty hidden>ไม่มีโต๊ะรอพนักงาน</p>
            <ul data-alert-calls></ul>
        </section>

        <section aria-labelledby="front-alerts-order-title">
            <h3 id="front-alerts-order-title" tabindex="-1">ออเดอร์ใหม่ <span data-order-count></span></h3>
            <p data-alert-orders-empty hidden>ไม่มีออเดอร์รอรับ</p>
            <ul data-alert-orders></ul>
            <div class="front-alerts__more" data-alert-more hidden>
                <a class="front-alerts__all" href="{{ route('back-office.orders.index') }}">เปิดคิวออเดอร์โต๊ะ</a>
                <a class="front-alerts__all" href="{{ route('back-office.pickups.index') }}">เปิดคิวกลับบ้าน</a>
            </div>
        </section>
    </div>
    <template data-call-template>
        <li class="front-alerts__call">
            <div><strong></strong><time></time></div>
            <button type="button">รับเรื่อง</button>
        </li>
    </template>
    <template data-order-template>
        <li><a class="front-alerts__order"><strong></strong><span></span><x-back-office-icon name="arrow-right" /></a></li>
    </template>
</details>
