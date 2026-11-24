@php
    $token = request()->route('token');
    $menuUrl = route('ordering.orders.create', $token, absolute: false);
    $recoveryUrl = route('ordering.tables.resolve', $token, absolute: false);
@endphp

<x-back-office-layout title="ออเดอร์ของคุณ" body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
        <script src="{{ asset('js/self-order.js') }}" defer></script>
    </x-slot:head>

    <div class="self-order" data-self-order-history data-history-url="{{ route('ordering.orders.index', $token, absolute: false) }}">
        @include('ordering.self-order-header')
        @include('ordering.self-order-navigation', ['token' => $token, 'active' => 'orders'])

        <main class="so-wrap so-page so-history-page" id="so-main">
            <header class="so-page-heading so-section-heading">
                <div>
                    <h1>ออเดอร์ของคุณ</h1>
                    <p>แสดงออเดอร์ที่ส่งจากเบราว์เซอร์นี้ในรอบปัจจุบัน</p>
                </div>
                <button class="so-secondary" type="button" data-refresh hidden>อัปเดตสถานะ</button>
            </header>

            <p class="so-feedback" role="status" tabindex="-1" data-order-success hidden></p>
            <p class="so-error" role="status" data-history-error hidden></p>
            <div class="so-error" data-history-closed hidden>
                <p role="alert" tabindex="-1">รอบโต๊ะนี้ปิดแล้ว</p>
                <a class="so-link" href="{{ $recoveryUrl }}">ดูวิธีเปิดเมนูใหม่</a>
            </div>

            <div data-order-history-content aria-busy="false">
                @if ($orders->isEmpty())
                    <section class="so-empty so-history-empty" aria-labelledby="so-history-empty">
                        <h2 id="so-history-empty">คุณยังไม่มีออเดอร์ในรอบนี้</h2>
                        <p>เมื่อส่งออเดอร์แล้ว คุณจะติดตามสถานะอาหารได้ที่นี่</p>
                        <a class="so-primary" href="{{ $menuUrl }}">กลับไปเลือกอาหาร</a>
                    </section>
                @else
                    @if ($orders->count() > 30)
                        <p class="so-muted">แสดง 30 ออเดอร์ล่าสุดของคุณ</p>
                    @endif
                    <ol class="so-history">
                        @foreach ($orders->take(30) as $order)
                            <li class="so-history-order" id="order-{{ $order->id }}">
                                <header class="so-history-heading">
                                    <div class="so-history-reference">
                                        <span class="so-history-symbol"><x-back-office-icon name="receipt" /></span>
                                        <div>
                                            <h2>ออเดอร์ #{{ $order->id }}</h2>
                                            <time datetime="{{ $order->created_at->toIso8601String() }}">
                                                {{ $order->created_at->copy()->timezone('Asia/Bangkok')->format('H:i') }} น.
                                            </time>
                                        </div>
                                    </div>
                                    <strong class="so-order-status" data-status="{{ $order->status->value }}">{{ $order->status->label() }}</strong>
                                </header>
                                <ul class="so-history-lines">
                                    @foreach ($order->items as $item)
                                        <li>
                                            <span>{{ $item->quantity }} × {{ $item->menu_item_name }}
                                                @if ($item->options_snapshot)
                                                    <small>{{ collect($item->options_snapshot)->pluck('name')->implode(' · ') }}</small>
                                                @endif
                                            </span>
                                            <span class="so-amount">฿{{ number_format($item->line_total_satang / 100, 2) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <footer class="so-history-footer">
                                    <p class="so-order-total"><span>ยอดออเดอร์</span><strong class="so-amount">฿{{ number_format($order->total_satang / 100, 2) }}</strong></p>
                                    @if ($order->customer_user_id === null && (auth()->guest() || auth()->user()->can('access-customer-account')))
                                        <form method="post" action="{{ route('ordering.orders.claim', [$token, $order]) }}">
                                            @csrf
                                            <button type="submit" class="so-secondary">ผูกออเดอร์นี้กับบัญชี</button>
                                        </form>
                                    @elseif ($order->customer_user_id !== null)
                                        <p class="so-muted">ผูกกับบัญชีแล้ว</p>
                                    @endif
                                </footer>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </main>
    </div>
</x-back-office-layout>
