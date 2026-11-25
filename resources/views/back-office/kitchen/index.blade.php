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
                <div>
                    <h1>จอครัว</h1>
                    <p>คิวออเดอร์หน้าร้านและกลับบ้าน</p>
                </div>
            </div>
            <a class="kitchen-control" data-back-office href="{{ route(auth()->user()->back_office_role->dashboardRoute()) }}">
                <x-back-office-icon name="home" /> กลับหลังร้าน
            </a>
        </header>

        <div class="kitchen-toolbar">
            <div>
                <p class="kitchen-connection" data-connection data-state="loading" role="status">กำลังตรวจคิวล่าสุด</p>
                <p class="kitchen-last-update" data-last-update hidden>โหลดล่าสุด <time></time> น.</p>
            </div>
            <div class="kitchen-controls">
                <button class="kitchen-control" type="button" data-sound aria-label="เสียงออเดอร์" aria-pressed="false" disabled>เสียงออเดอร์ ปิด</button>
                <button class="kitchen-control" type="button" data-refresh disabled>โหลดคิวล่าสุด</button>
            </div>
        </div>

        <div class="kitchen-feedback">
            <p class="kitchen-message" data-activity role="status" aria-atomic="true"></p>
            <p class="kitchen-message" data-notice role="status" aria-atomic="true"></p>
        </div>
        <noscript><p class="kitchen-message">เปิด JavaScript เพื่อรับออเดอร์และอัปเดตคิวครัว</p></noscript>

        <nav class="kitchen-jumps" data-queue-nav aria-label="ไปยังคิว">
            @foreach ($lanes as $lane)
                @php($status = $lane['status'])
                <a href="#kitchen-{{ $status->value }}" data-queue-link="{{ $status->value }}">
                    {{ $status->label() }} <span class="kitchen-jump-count" data-queue-count>{{ $lane['orders']->count() }}</span>
                </a>
            @endforeach
        </nav>

        <div class="kitchen-board" data-board>
            @include('back-office.kitchen.board')
        </div>

        <dialog class="kitchen-confirm" data-serve-dialog aria-labelledby="kitchen-confirm-title" aria-describedby="kitchen-confirm-order">
            <form method="dialog">
                <h2 id="kitchen-confirm-title">เสิร์ฟออเดอร์นี้แล้วใช่ไหม</h2>
                <p id="kitchen-confirm-order" data-serve-order></p>
                <div class="kitchen-controls">
                    <button class="kitchen-control" type="submit" value="cancel" autofocus>ย้อนกลับ</button>
                    <button class="kitchen-primary" type="submit" value="served" data-confirm-served>ยืนยันว่าเสิร์ฟแล้ว</button>
                </div>
            </form>
        </dialog>
    </main>
</x-back-office-layout>
