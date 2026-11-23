<x-back-office-workspace title="ออเดอร์และ Mobile POS">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
        <script src="{{ asset('js/orders.js') }}" defer></script>
    </x-slot:head>

    <div class="orders-page">
        <header class="workspace-heading orders-heading">
            <div>
                <h1>ออเดอร์และ Mobile POS</h1>
                <p>เลือกรอบโต๊ะเพื่อรับออเดอร์ อัปเดตสถานะ หรือสั่งแทนลูกค้า</p>
            </div>
        </header>

        <div class="orders-notice orders-notice--new" role="status"
            data-order-notifications="{{ route('back-office.orders.notifications') }}"
            @if (! $notification['latest_url']) hidden @endif>
            <span data-pending-label>{{ $notification['count'] }} ออเดอร์รอรับ</span>
            <a data-pending-link href="{{ $notification['latest_url'] ?? route('back-office.orders.index') }}">เปิดออเดอร์ล่าสุด</a>
        </div>

        @if (session('order_notice'))
            <p class="orders-notice orders-notice--success" role="status">{{ session('order_notice') }}</p>
        @endif
        @error('status')
            <p class="orders-notice orders-notice--error" role="alert">{{ $message }}</p>
        @enderror

        <div class="orders-workspace">
            <nav class="orders-panel orders-rounds" aria-labelledby="order-rounds-title">
                <h2 id="order-rounds-title">รอบโต๊ะ</h2>
                @forelse ($rounds as $round)
                    <a class="orders-round" href="{{ route('back-office.orders.index', ['table_session_id' => $round->id, 'rounds_page' => $rounds->currentPage()]) }}"
                        @if ($selectedRound?->is($round)) aria-current="true" @endif>
                        <strong>{{ $round->table->name }}</strong>
                        <span>รอบ #{{ $round->id }} · {{ $round->closed_at ? 'ปิดแล้ว' : 'เปิดอยู่' }}</span>
                    </a>
                @empty
                    <p class="orders-muted">ยังไม่มีรอบโต๊ะ</p>
                @endforelse
                @include('orders.pagination', ['pages' => $rounds, 'label' => 'หน้ารอบโต๊ะ'])
            </nav>

            @if ($selectedRound)
                <section class="orders-panel orders-round-detail" aria-labelledby="order-detail-title">
                    <header class="orders-split">
                        <div>
                            <h2 id="order-detail-title">{{ $selectedRound->table->name }} · รอบ #{{ $selectedRound->id }}</h2>
                            <p class="orders-muted">
                                {{ $selectedRound->closed_at ? 'ปิดแล้ว' : 'เปิดอยู่' }} · เปิด {{ $selectedRound->opened_at->timezone('Asia/Bangkok')->format('d/m/Y H:i') }}
                            </p>
                        </div>
                        @if (! $selectedRound->closed_at)
                            <a class="orders-button orders-button--primary" href="{{ route('back-office.orders.create', $selectedRound) }}">
                                <x-back-office-icon name="receipt" /> สั่งแทนลูกค้า
                            </a>
                        @endif
                    </header>

                    <div class="orders-subtotal orders-split">
                        <span>ยอดออเดอร์ก่อนส่วนลด</span>
                        <strong>฿{{ number_format($subtotalSatang / 100, 2) }}</strong>
                    </div>

                    @forelse ($orders as $order)
                        <article class="orders-ticket" id="order-{{ $order->id }}" aria-labelledby="order-title-{{ $order->id }}">
                            <header class="orders-split">
                                <div>
                                    <h3 id="order-title-{{ $order->id }}">ออเดอร์ #{{ $order->id }}</h3>
                                    <p class="orders-muted">{{ $order->created_at->timezone('Asia/Bangkok')->format('H:i') }} น.</p>
                                </div>
                                <div class="orders-badges">
                                    <span class="orders-badge">{{ $order->source->label() }}</span>
                                    <span class="orders-badge orders-badge--{{ $order->status->value }}">{{ $order->status->label() }}</span>
                                </div>
                            </header>
                            <ul class="orders-ticket-lines">
                                @foreach ($order->items as $item)
                                    <li class="orders-split">
                                        <div>
                                            {{ $item->menu_item_name }} × {{ $item->quantity }}
                                            @if ($item->options_snapshot)
                                                <small>{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</small>
                                            @endif
                                        </div>
                                        <span>฿{{ number_format($item->line_total_satang / 100, 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <footer class="orders-split orders-ticket-footer">
                                <strong>รวม ฿{{ number_format($order->total_satang / 100, 2) }}</strong>
                                @if (! $selectedRound->closed_at && $order->status !== \App\Enums\OrderStatus::Cancelled)
                                    <div class="orders-actions">
                                        @if ($next = $order->status->next())
                                            <form action="{{ route('back-office.orders.update', $order) }}" method="post">
                                                @csrf
                                                @method('PATCH')
                                                <button class="orders-button orders-button--secondary" name="status" value="{{ $next->value }}">
                                                    {{ $next === \App\Enums\OrderStatus::Accepted ? 'รับออเดอร์' : $next->label() }}
                                                </button>
                                            </form>
                                        @endif
                                        @can('cancel', $order)
                                            <form action="{{ route('back-office.orders.cancel', $order) }}" method="post" data-cancel-order>
                                                @csrf
                                                @method('PATCH')
                                                <button class="orders-button orders-button--danger">ยกเลิกออเดอร์</button>
                                            </form>
                                        @endcan
                                    </div>
                                @endif
                            </footer>
                        </article>
                    @empty
                        <p class="orders-empty">รอบโต๊ะนี้ยังไม่มีออเดอร์</p>
                    @endforelse
                    @include('orders.pagination', ['pages' => $orders, 'label' => 'หน้าออเดอร์'])
                </section>
            @endif
        </div>
    </div>
</x-back-office-workspace>
