<x-back-office-layout :title="$tableSession ? 'สั่งอาหาร' : 'QR ใช้งานไม่ได้'" body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
    </x-slot:head>

    <div class="self-order so-qr-page">
        @include('ordering.self-order-header')

        <main class="so-wrap so-recovery" id="so-main">
            <div class="so-recovery-card">
                <div class="so-recovery-symbol"><x-back-office-icon name="qr" /></div>
                @if ($tableSession)
                    <h1>{{ $tableSession->table->name }}</h1>
                    <p>ตอนนี้ยังเปิดเมนูไม่ได้ แจ้งพนักงานที่โต๊ะเพื่อสั่งอาหารได้เลย</p>
                @else
                    <h1>QR ใช้งานไม่ได้</h1>
                    <p>รอบโต๊ะอาจปิดแล้ว หรือ QR ไม่ตรงกับรอบปัจจุบัน</p>
                    <div class="so-recovery-next">
                        <strong>แจ้งพนักงานที่โต๊ะของคุณ</strong>
                        <p>ขอ QR ของรอบปัจจุบัน แล้วสแกนใหม่เพื่อเปิดเมนู</p>
                    </div>
                @endif
            </div>
        </main>
    </div>
</x-back-office-layout>
