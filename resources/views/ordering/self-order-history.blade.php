@php
    $token = request()->route('token');
    $menuUrl = route('ordering.orders.create', $token, absolute: false);
    $recoveryUrl = route('ordering.tables.resolve', $token, absolute: false);
    $recentOrder = $orders->take(30)->firstWhere('id', $recentOrderId);
    $canUseAccount = auth()->guest() || auth()->user()->can('access-customer-account');
    $canClaim = fn ($order) => $canUseAccount && $order->source === \App\Enums\OrderSource::Qr && $order->customer_user_id === null;
    $selected = auth()->guest() ? (\App\Services\Reviews\OrderClaim::guestSelection()['orders'] ?? []) : [];
@endphp

<x-back-office-layout title="ออเดอร์ของคุณ" customer body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
        <script src="{{ asset('js/self-order.js') }}" defer></script>
        @include('ordering.service-call-assets')
    </x-slot:head>

    <div class="self-order so-history-screen" data-self-order-history data-history-url="{{ route('ordering.orders.index', $token, absolute: false) }}">
        <x-customer-masthead :table-name="$tableSession->table->name ?? null" />
        @include('ordering.self-order-navigation', ['token' => $token, 'active' => 'orders'])

        <main class="so-wrap so-page so-history-page" id="so-main">
            <header class="so-page-heading so-history-intro">
                <h1>ออเดอร์ของคุณ</h1>
                <p>ติดตามอาหารที่สั่งจากเบราว์เซอร์นี้ในรอบปัจจุบัน</p>
            </header>

            @if (session('membership_order_notice'))
                <p class="so-feedback" role="status">กด “เก็บออเดอร์ไว้ดูย้อนหลัง” ที่รายการที่ต้องการเก็บ จากนั้นสมัครสมาชิกหรือเข้าสู่ระบบ</p>
            @endif
            @if ($selected)
                <p class="so-feedback" role="status">เลือกไว้ {{ count($selected) }} ออเดอร์</p>
                <p><a class="so-link" href="{{ route('customer.login') }}">เข้าสู่ระบบหรือสมัครสมาชิกเพื่อยืนยัน</a></p>
            @endif

            @include('ordering.self-order-confirmation')
            <p class="so-error" role="status" data-history-error hidden></p>
            <div class="so-error" data-history-closed hidden>
                <p role="alert" tabindex="-1">รอบโต๊ะนี้ปิดแล้ว</p>
                <a class="so-link" href="{{ $recoveryUrl }}">ดูวิธีเปิดเมนูใหม่</a>
            </div>

            <section class="so-history-summary" aria-labelledby="so-history-total-label" data-history-summary>
                <h2 id="so-history-total-label">ยอดรวมออเดอร์ของคุณ (ก่อนส่วนลด)</h2>
                <p class="so-history-grand-total" data-history-total>฿{{ number_format($historyTotalSatang / 100, 2) }}</p>
            </section>

            @include('ordering.order-history-promotion')

            <div class="so-history-toolbar" data-history-toolbar>
                <h2 id="so-history-list-heading" tabindex="-1">รายการออเดอร์</h2>
                <button class="so-secondary so-history-refresh" type="button" data-refresh hidden>
                    <x-back-office-icon name="refresh" />
                    <span data-refresh-label>อัปเดตสถานะ</span>
                </button>
            </div>

            <div data-order-history-content aria-busy="false">
                @if ($orders->isEmpty())
                    <section class="so-empty so-history-empty" aria-labelledby="so-history-empty">
                        <h3 id="so-history-empty">คุณยังไม่มีออเดอร์ในรอบนี้</h3>
                        <p>เมื่อส่งออเดอร์แล้ว คุณจะติดตามสถานะอาหารได้ที่นี่</p>
                        <a class="so-primary" href="{{ $menuUrl }}">กลับไปเลือกอาหาร</a>
                    </section>
                @else
                    @if ($orders->count() > 30)
                        <p class="so-muted">แสดง 30 ออเดอร์ล่าสุดของคุณ</p>
                    @endif
                    <ol class="so-history" role="list" aria-labelledby="so-history-list-heading">
                        @foreach ($orders->take(30) as $order)
                            @php($orderAmount = '฿'.number_format($order->history_order_satang / 100, 2))
                            <li class="so-history-order" id="order-{{ $order->id }}"
                                data-order-amount="{{ $orderAmount }}">
                                <header class="so-history-heading">
                                    <div class="so-history-reference">
                                        <span class="so-history-symbol"><x-back-office-icon name="receipt" /></span>
                                        <div>
                                            <h3>ออเดอร์ #{{ $order->id }}</h3>
                                            <time datetime="{{ $order->created_at->toIso8601String() }}">
                                                {{ $order->created_at->copy()->timezone('Asia/Bangkok')->format('H:i') }} น.
                                            </time>
                                        </div>
                                    </div>
                                    <div class="so-history-order-meta">
                                        <strong class="so-amount"><span class="sr-only">ยอดออเดอร์</span> {{ $orderAmount }}</strong>
                                        <strong class="so-order-status" data-status="{{ $order->status->value }}">{{ $order->status->label() }}</strong>
                                    </div>
                                </header>
                                <ul class="so-history-lines">
                                    @foreach ($order->items as $item)
                                        <li>
                                            <span class="so-history-item">{{ $item->chargedQuantity() }} × {{ $item->menu_item_name }}
                                                @if ($item->options_snapshot)
                                                    <small>{{ collect($item->options_snapshot)->pluck('name')->implode(' · ') }}</small>
                                                @endif
                                                @if ($item->cancelled_quantity > 0)
                                                    <small>ตัดออก {{ $item->cancelled_quantity }} จาก {{ $item->quantity }}</small>
                                                @endif
                                            </span>
                                            <span class="so-amount">฿{{ number_format($item->chargedTotalSatang() / 100, 2) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($canClaim($order) || $order->customer_user_id !== null)
                                    <footer class="so-history-footer">
                                        @if ($canClaim($order))
                                            @include('ordering.order-claim-form')
                                        @else
                                            <p class="so-muted">ผูกกับบัญชีแล้ว</p>
                                        @endif
                                    </footer>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </main>
    </div>
</x-back-office-layout>
