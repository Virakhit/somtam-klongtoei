<x-back-office-workspace :title="'QR สั่งอาหาร · '.$tableSession->table->name">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
        @if ($orderUrl)
            <script src="{{ asset('js/table-qr-vendor/qrcode-generator-2.0.4.js') }}" defer></script>
            <script src="{{ asset('js/back-office-table-qr.js') }}" defer></script>
        @endif
    </x-slot:head>

    <div class="workspace-heading">
        <div>
            <h1>QR สั่งอาหาร · {{ $tableSession->table->name }}</h1>
            <p>รอบ #{{ $tableSession->id }}</p>
        </div>
        <a class="table-module-link" href="{{ route('back-office.tables.index') }}">กลับหน้ารายการโต๊ะ</a>
    </div>

    <section class="workspace-panel table-module-qr" aria-label="QR สั่งอาหาร">
        @if ($orderUrl)
            <img data-table-qr alt="สแกน QR เพื่อสั่งอาหารที่โต๊ะ {{ $tableSession->table->name }}" width="320" height="320" hidden>
            <p data-table-qr-help hidden>ให้ลูกค้าสแกน QR เพื่อเปิดหน้าสั่งอาหารของโต๊ะนี้</p>
            <a data-table-order-link class="table-module-link" href="{{ $orderUrl }}" rel="noreferrer">เปิดลิงก์สั่งอาหาร</a>
        @else
            <p>รอบโต๊ะนี้ปิดแล้ว QR ของรอบนี้หมดอายุ</p>
        @endif
    </section>
</x-back-office-workspace>
