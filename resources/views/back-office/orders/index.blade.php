<x-back-office-workspace title="คิวออเดอร์">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
        <script src="{{ asset('js/orders.js') }}" defer></script>
    </x-slot:head>

    <div class="orders-page orders-queue" data-order-queue>
        <header class="orders-queue-heading">
            <h1>คิวออเดอร์</h1>
            <a class="orders-button orders-button--secondary" href="{{ route('back-office.pickups.index') }}">คิวกลับบ้าน</a>
            <div data-order-notifications="{{ route('back-office.orders.notifications') }}"
                @class(['orders-live', 'orders-live--active' => $notification['latest_url']])>
                <span class="orders-live__count">
                    <span class="orders-live__dot" aria-hidden="true"></span>
                    <span role="status" data-pending-label>{{ $notification['count'] }} ออเดอร์รอรับ</span>
                </span>
                <a class="orders-button orders-button--quiet" data-pending-link
                    href="{{ $notification['latest_url'] ?? route('back-office.orders.index') }}" @if (! $notification['latest_url']) hidden @endif>
                    เปิดออเดอร์ล่าสุด <x-back-office-icon name="arrow-right" />
                </a>
            </div>
        </header>

        @if (session('order_notice'))
            <p class="orders-notice orders-notice--success" role="status">{{ session('order_notice') }}</p>
        @endif
        @error('status')
            <p class="orders-notice orders-notice--error" role="alert">{{ $message }}</p>
        @enderror
        @error('stock')
            <p class="orders-notice orders-notice--error" role="alert">{{ $message }}</p>
        @enderror

        <div class="orders-queue-layout">
            <details class="orders-round-picker" data-round-picker open>
                <summary id="order-rounds-title">
                    <x-back-office-icon name="table" />
                    <span class="orders-round-picker__wide">รอบโต๊ะ</span>
                    <span class="orders-round-picker__compact">เปลี่ยนรอบโต๊ะ</span>
                    <x-back-office-icon name="chevron" />
                </summary>
                <nav aria-labelledby="order-rounds-title">
                    @forelse ($rounds as $round)
                        <a class="orders-round-choice" href="{{ route('back-office.orders.index', ['table_session_id' => $round->id, 'rounds_page' => $rounds->currentPage()]) }}"
                            @if ($selectedRound?->is($round)) aria-current="true" @endif>
                            <span>
                                <strong>{{ $round->table->name }}</strong>
                                <small>รอบ #{{ $round->id }}</small>
                            </span>
                            <small class="{{ $round->closed_at ? '' : 'orders-round-open' }}">{{ $round->closed_at ? 'ปิดแล้ว' : 'เปิดอยู่' }}</small>
                        </a>
                    @empty
                        <p class="orders-muted">ยังไม่มีรอบโต๊ะ</p>
                    @endforelse
                </nav>
                @include('orders.pagination', ['pages' => $rounds, 'label' => 'หน้ารอบโต๊ะ'])
            </details>

            @if ($selectedRound)
                <section class="orders-register" aria-labelledby="order-detail-title">
                    <header class="orders-register-heading">
                        <div>
                            <h2 id="order-detail-title">{{ $selectedRound->table->name }}</h2>
                            <p class="orders-muted">
                                รอบ #{{ $selectedRound->id }} · {{ $selectedRound->closed_at ? 'ปิดแล้ว' : 'เปิดอยู่' }}
                                <span class="orders-register-time">เปิด {{ $selectedRound->opened_at->timezone('Asia/Bangkok')->format('d/m/Y H:i') }}</span>
                            </p>
                        </div>
                        @if ($selectedRound->acceptsOrders())
                            <a class="orders-button orders-button--primary" href="{{ route('back-office.orders.create', $selectedRound) }}">
                                <x-back-office-icon name="plus" /> สั่งแทนลูกค้า
                            </a>
                        @endif
                    </header>

                    <div class="orders-register-summary">
                        <span><strong>{{ $orders->total() }} ออเดอร์</strong>@if ($orders->isNotEmpty()) · รอรับขึ้นก่อน@endif</span>
                        <div>
                            <span>ยอดออเดอร์ก่อนส่วนลด</span>
                            <strong>฿{{ number_format($subtotalSatang / 100, 2) }}</strong>
                        </div>
                    </div>

                    @if ($orders->isNotEmpty())
                        <ol class="orders-register-list" start="{{ $orders->firstItem() }}">
                            @foreach ($orders as $order)
                                @include('back-office.orders.ticket', ['order' => $order, 'roundClosed' => $selectedRound->closed_at !== null, 'roundPaid' => $selectedRound->hasPayment()])
                            @endforeach
                        </ol>
                    @else
                        <div class="orders-blank">
                            <x-back-office-icon name="receipt" />
                            <h3>รอบโต๊ะนี้ยังไม่มีออเดอร์</h3>
                            @if (! $selectedRound->closed_at)
                                <p>เมื่อมีออเดอร์จาก QR หรือ Mobile POS รายการจะแสดงที่นี่</p>
                            @endif
                        </div>
                    @endif
                    @include('orders.pagination', ['pages' => $orders, 'label' => 'หน้าออเดอร์'])
                </section>
            @else
                <section class="orders-register orders-blank">
                    <x-back-office-icon name="table" />
                    <h2>ยังไม่มีรอบโต๊ะ</h2>
                    <a class="orders-button orders-button--secondary" href="{{ route('back-office.tables.index') }}">ไปเปิดรอบโต๊ะ</a>
                </section>
            @endif
        </div>

        @if ($selectedRound?->acceptsOrders() && auth()->user()->can('cancel', \App\Models\Order::class))
            <dialog class="orders-cancel-dialog" aria-labelledby="orders-cancel-heading" aria-describedby="orders-cancel-description" data-cancel-dialog>
                <form method="dialog">
                    <h2 id="orders-cancel-heading">ยืนยันการยกเลิก <span data-cancel-number></span></h2>
                    <p id="orders-cancel-description">ยอดของออเดอร์นี้จะถูกนำออกจากยอดรวมของรอบโต๊ะ</p>
                    <div class="orders-actions">
                        <button class="orders-button orders-button--secondary" value="keep" autofocus>เก็บออเดอร์ไว้</button>
                        <button class="orders-button orders-button--primary" value="cancel">ยืนยันยกเลิกออเดอร์</button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
</x-back-office-workspace>
