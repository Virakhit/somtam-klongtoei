@php
    $shopName = $shopProfile->displayName();
    $tableName = $tableSession->table->name;
    $tableLabel = str_starts_with($tableName, 'โต๊ะ') ? $tableName : 'โต๊ะ '.$tableName;
    $orderRouteParameters = ['token' => $tableSession->qr_token];
    $devOrigin = app()->environment('local', 'testing') ? config('dev.origin') : null;
    $orderUrl = $devOrigin
        ? $devOrigin.route('ordering.tables.resolve', $orderRouteParameters, absolute: false)
        : route('ordering.tables.resolve', $orderRouteParameters);
@endphp

<link rel="stylesheet" href="{{ asset('css/back-office-table-qr.css') }}">

<dialog class="table-qr-workspace table-qr-surface" aria-labelledby="table-qr-heading" aria-describedby="table-qr-table"
    data-table-qr-dialog open @if (mb_strwidth($shopName) + mb_strwidth($tableLabel) > 45) data-table-qr-long-slip @endif>
    <header class="table-qr-workspace__header">
        <h2 id="table-qr-heading" tabindex="-1" autofocus>QR สั่งอาหาร</h2>
        <a class="table-qr-control table-qr-control--secondary" href="{{ route('back-office.tables.index', $listQuery) }}" data-table-qr-close>ปิด</a>
    </header>

    <div class="table-qr-workspace__body">
        <figure class="table-qr-slip">
            <p class="table-qr-slip__shop">{{ $shopName }}</p>
            <p class="table-qr-slip__table" id="table-qr-table">{{ $tableLabel }}</p>
            <p class="table-qr-slip__session">รอบ #{{ $tableSession->id }}</p>
            <div class="table-qr-stage" data-table-qr-alt="QR สั่งอาหารสำหรับ {{ $tableLabel }}">
                <p class="table-qr-stage__status" role="status" data-table-qr-status></p>
                <noscript><p class="table-qr-stage__status">เปิดลิงก์สั่งอาหารเพื่อใช้งานต่อ</p></noscript>
            </div>
            <figcaption data-table-qr-help hidden>สแกน QR เพื่อสั่งอาหาร</figcaption>
        </figure>

        <div class="table-qr-workspace__actions">
            <fieldset class="table-qr-paper" data-table-qr-print-options disabled>
                <legend>หน้ากว้างกระดาษ</legend>
                <div class="table-qr-paper__choices">
                    <label>
                        <input type="radio" name="table-qr-paper" value="58" data-table-qr-paper checked>
                        <span>58 มม.</span>
                    </label>
                    <label>
                        <input type="radio" name="table-qr-paper" value="80" data-table-qr-paper>
                        <span>80 มม.</span>
                    </label>
                </div>
                <button class="table-qr-control table-qr-control--print" type="button" data-table-qr-print>พิมพ์ใบ QR</button>
            </fieldset>

            <div class="table-qr-workspace__links">
                <button class="table-qr-control table-qr-control--link" type="button" title="เลือกบันทึกเป็น PDF ในหน้าต่างพิมพ์" data-table-qr-pdf disabled>จัดหน้า PDF</button>
                <a class="table-qr-control table-qr-control--link" href="{{ $orderUrl }}" rel="noreferrer" data-table-order-link>เปิดลิงก์สั่งอาหาร</a>
            </div>
        </div>
    </div>
</dialog>
