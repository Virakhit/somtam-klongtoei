<x-back-office-layout title="จอครัว" body-class="kitchen-page">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="stylesheet" href="{{ asset('css/back-office-kitchen.css') }}">
        <script src="{{ asset('js/back-office-kitchen.js') }}" defer></script>
    </x-slot:head>

    <main class="kitchen" data-kitchen data-snapshot-url="{{ route('back-office.kitchen.snapshot') }}">
        <header class="kitchen-header">
            <div class="kitchen-title">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" width="52" height="52" alt="">
                <h1>จอครัว</h1>
            </div>
            <a class="kitchen-control" href="{{ route(auth()->user()->back_office_role->dashboardRoute()) }}">กลับหลังร้าน</a>
        </header>

        <div class="kitchen-toolbar">
            <p class="kitchen-connection" data-connection data-state="loading" role="status">กำลังเชื่อมต่อ</p>
            <div class="kitchen-controls">
                <button class="kitchen-control" type="button" data-sound aria-label="เสียงแจ้งเตือนออเดอร์ใหม่" aria-pressed="false" disabled>เปิดเสียงแจ้งเตือน</button>
                <button class="kitchen-control" type="button" data-refresh disabled>โหลดล่าสุด</button>
            </div>
        </div>
        <p class="kitchen-notice" data-notice role="status" aria-atomic="true"></p>
        <noscript><p class="kitchen-notice">เปิด JavaScript เพื่อรับออเดอร์และอัปเดตคิวครัว</p></noscript>

        <div class="kitchen-board" data-board>
            @include('back-office.kitchen.board')
        </div>
    </main>
</x-back-office-layout>
