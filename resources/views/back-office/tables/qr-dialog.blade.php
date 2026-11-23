@php
    $shopName = $shopProfile->displayName();
    $tableName = $tableSession->table->name;
    $tableLabel = ctype_digit($tableName) ? 'โต๊ะ '.$tableName : $tableName;
@endphp

<dialog class="table-qr-dialog" aria-labelledby="table-qr-heading" data-table-qr-dialog open
    @if (mb_strwidth($shopName) + mb_strwidth($tableLabel) > 45) data-table-qr-long-slip @endif>
    <div class="table-qr-dialog__slip">
        <p class="table-qr-dialog__shop">{{ $shopName }}</p>
        <h2 id="table-qr-heading">QR สั่งอาหาร</h2>
        <p class="table-qr-dialog__table">{{ $tableLabel }}</p>
        <img data-table-qr alt="สแกน QR เพื่อสั่งอาหารที่โต๊ะ {{ $tableName }}" width="256" height="256" hidden>
        <p data-table-qr-help hidden>สแกน QR เพื่อสั่งอาหาร</p>
    </div>
    <p class="table-qr-dialog__error table-module-error" role="status" data-table-qr-error hidden>สร้าง QR ไม่สำเร็จ กรุณาเปิดลิงก์สั่งอาหาร</p>
    <div class="table-qr-dialog__actions">
        <a class="table-module-link" href="{{ route('ordering.tables.resolve', ['token' => $tableSession->qr_token]) }}" rel="noreferrer" data-table-order-link>เปิดลิงก์สั่งอาหาร</a>
        <a class="table-module-button" href="{{ route('back-office.tables.index', $listQuery) }}" data-table-qr-close autofocus>ปิด</a>
        <div class="table-qr-dialog__print-options" data-table-qr-print-options hidden>
            <label class="workspace-visually-hidden" for="table-qr-paper">หน้ากว้างกระดาษ</label>
            <select id="table-qr-paper" class="table-module-button" data-table-qr-paper>
                <option value="58">58 มม.</option>
                <option value="80">80 มม.</option>
            </select>
            <button class="table-module-button table-module-button--primary" type="button" data-table-qr-print>พิมพ์ใบ QR</button>
        </div>
    </div>
</dialog>
