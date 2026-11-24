@php
    $tableName = $tableSession->table->name;
    $tableLabel = str_starts_with($tableName, 'โต๊ะ') ? $tableName : 'โต๊ะ '.$tableName;
@endphp

<x-back-office-workspace title="QR หมดอายุ">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-table-qr.css') }}">
    </x-slot:head>

    <section class="table-qr-expired table-qr-surface" aria-labelledby="expired-qr-heading">
        <h1 id="expired-qr-heading">QR หมดอายุ</h1>
        <div class="table-qr-expired__table">
            <p>{{ $tableLabel }}</p>
            <p>รอบ #{{ $tableSession->id }}</p>
        </div>
        <p class="table-qr-expired__notice">รอบโต๊ะนี้ปิดแล้ว เปิดรอบใหม่จากหน้ารายการโต๊ะเพื่อสร้าง QR ให้ลูกค้า</p>
        <a class="table-qr-control table-qr-control--secondary" href="{{ route('back-office.tables.index', request()->only(['q', 'status', 'page'])) }}">กลับหน้ารายการโต๊ะ</a>
    </section>
</x-back-office-workspace>
