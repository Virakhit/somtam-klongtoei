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
            <a class="overview-button overview-button--primary" href="{{ route('back-office.tables.index', ['status' => 'available']) }}">
                <x-back-office-icon name="plus" /> เปิดโต๊ะ
            </a>
        </header>

        <div class="shift-layout">
            <nav class="shift-stations" aria-labelledby="shift-stations-title">
                <h2 id="shift-stations-title">จุดบริการ</h2>
                <div class="shift-stations__links">
                    <x-dashboard-action :href="route('back-office.orders.index')" label="คิวออเดอร์" icon="receipt">เปิด Mobile POS</x-dashboard-action>
                    <x-dashboard-action :href="route('back-office.kitchen.index')" label="จอครัว" icon="kitchen">ทำอาหารและเสิร์ฟ</x-dashboard-action>
                    <x-dashboard-action :href="route('back-office.pickups.index')" label="คิวกลับบ้าน" icon="shop">ตรวจรายการรับที่ร้าน</x-dashboard-action>
                    <x-dashboard-action :href="route('back-office.payments.index')" label="จุดคิดเงิน" icon="wallet">ชำระเงินและปิดรอบ</x-dashboard-action>
                </div>
            </nav>
            <section class="shift-board" aria-labelledby="shift-tables-title">
                <header class="shift-board__head">
                    <h2 id="shift-tables-title">โต๊ะที่เปิดรอบ <span>{{ $rounds->count() }}</span></h2>
                    <a href="{{ route('back-office.tables.index') }}">จัดการโต๊ะ <x-back-office-icon name="arrow-right" /></a>
                </header>
                @if ($rounds->count() > 6)
                    <label class="shift-search" hidden data-shift-search>
                        <span class="workspace-visually-hidden">ค้นหาโต๊ะที่เปิดรอบ</span>
                        <input type="search" placeholder="ค้นหาชื่อโต๊ะ" aria-controls="shift-rounds">
                    </label>
                @endif
                <ul class="shift-rounds" id="shift-rounds" role="list">
                    @foreach ($rounds as $round)
                        <li class="shift-round" data-table-name="{{ $round->table->name }}">
                            <div class="shift-round__table">
                                <span class="shift-round__icon"><x-back-office-icon name="table" /></span>
                                <div>
                                    <h3>{{ $round->table->name }}</h3>
                                    <small>เปิด <time datetime="{{ $round->opened_at->toIso8601String() }}">{{ $round->opened_at->tz('Asia/Bangkok')->format('H:i') }}</time> น. · รอบ #{{ $round->id }}</small>
                                </div>
                            </div>
                            <div class="shift-round__actions">
                                @if ($round->acceptsOrders())
                                    <a class="overview-button overview-button--secondary" href="{{ route('back-office.orders.create', $round) }}" aria-label="สั่งอาหาร {{ $round->table->name }}">
                                        <x-back-office-icon name="plus" /> สั่งอาหาร
                                    </a>
                                    <a class="overview-text-link" href="{{ route('back-office.payments.index', ['session' => $round->id]) }}" aria-label="คิดเงิน {{ $round->table->name }}">คิดเงิน</a>
                                @else
                                    <span class="shift-paid">ชำระแล้ว</span>
                                    <a class="overview-text-link" href="{{ route('back-office.orders.index', ['table_session_id' => $round->id]) }}" aria-label="ดูออเดอร์ {{ $round->table->name }}">ดูออเดอร์</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($rounds->isEmpty())
                    <p class="shift-board__empty">ยังไม่มีโต๊ะที่เปิดรอบ</p>
                @elseif ($rounds->count() > 6)
                    <p class="shift-board__empty" role="status" data-shift-empty hidden>ไม่พบโต๊ะที่ตรงกับคำค้น</p>
                @endif
            </section>

        </div>

        <nav class="shift-support" aria-label="งานระหว่างกะ">
            <a class="overview-text-link" href="{{ route('back-office.menu.index') }}"><x-back-office-icon name="cutlery" /> เมนูอาหาร</a>
            <a class="overview-text-link" href="{{ route('back-office.reviews.index') }}"><x-back-office-icon name="star" /> รีวิวลูกค้า</a>
        </nav>
    </div>
</x-back-office-workspace>
