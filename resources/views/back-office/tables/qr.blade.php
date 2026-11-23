<x-back-office-workspace :title="'QR สั่งอาหาร · '.$tableSession->table->name">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
    </x-slot:head>

    <div class="workspace-heading">
        <div>
            <h1>QR สั่งอาหาร · {{ $tableSession->table->name }}</h1>
            <p>รอบ #{{ $tableSession->id }}</p>
        </div>
        <a class="table-module-link" href="{{ route('back-office.tables.index') }}">กลับหน้ารายการโต๊ะ</a>
    </div>

    <section class="workspace-panel table-module-qr" aria-label="QR สั่งอาหาร">
        <p>รอบโต๊ะนี้ปิดแล้ว QR ของรอบนี้หมดอายุ</p>
    </section>
</x-back-office-workspace>
