<x-back-office-workspace title="งานหน้าร้าน" :dashboard-current="true">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/dashboard-overview.css') }}">
    </x-slot:head>

    <div class="overview overview--employee">
        <header class="overview-heading">
            <div>
                <h1>งานหน้าร้าน</h1>
                <p>สวัสดี {{ auth()->user()->name }}</p>
            </div>
        </header>

        @include('back-office.workspace-shortcuts', [
            'leadRoute' => 'back-office.orders.index',
            'leadLabel' => 'เปิด Mobile POS',
            'leadIcon' => 'receipt',
            'leadDescription' => 'เลือกโต๊ะที่เปิดรอบเพื่อสั่งอาหารแทนลูกค้า',
            'actions' => [
                ['back-office.tables.index', 'เปิดโต๊ะและ QR', 'table', 'เปิดรอบและให้ลูกค้าสแกนสั่งอาหาร'],
                ['back-office.kitchen.index', 'จอครัว', 'kitchen', 'ดูคิวอาหารและยืนยันการเสิร์ฟ'],
                ['back-office.payments.index', 'คิดเงิน', 'wallet', 'ตรวจยอดชำระและปิดรอบโต๊ะ'],
            ],
        ])

        <section class="overview-section overview-support" aria-labelledby="shift-support-heading">
            <h2 id="shift-support-heading">งานระหว่างกะ</h2>
            <div class="overview-support__links">
                <x-dashboard-action :href="route('back-office.menu.index')" label="เมนูอาหาร" icon="cutlery">
                    ดูเมนูและเปิด–ปิดขาย
                </x-dashboard-action>
                <x-dashboard-action :href="route('back-office.reviews.index')" label="รีวิวลูกค้า" icon="star">
                    อ่านคะแนนและความคิดเห็น
                </x-dashboard-action>
            </div>
        </section>
    </div>
</x-back-office-workspace>
