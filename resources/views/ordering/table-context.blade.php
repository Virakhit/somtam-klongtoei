<x-back-office-layout :title="$tableSession ? 'สั่งอาหาร' : 'QR ใช้งานไม่ได้'" body-class="table-order-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
    </x-slot:head>

    <main class="table-order-context">
        <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="54" height="54">
        <strong>{{ $shopProfile->displayName() }}</strong>
        @if ($tableSession)
            <h1>{{ $tableSession->table->name }}</h1>
            <p>หน้าสั่งอาหารยังไม่พร้อมใช้งาน กรุณาสั่งกับพนักงาน</p>
        @else
            <h1>QR ใช้งานไม่ได้</h1>
            <p>กรุณาขอ QR ของรอบปัจจุบันจากพนักงาน</p>
        @endif
    </main>
</x-back-office-layout>
