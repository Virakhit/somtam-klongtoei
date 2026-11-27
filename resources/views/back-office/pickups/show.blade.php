@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentMethod')
@use('App\Services\Payments\CheckoutQuote')

<x-back-office-workspace title="ออเดอร์กลับบ้าน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/takeaway.css') }}">
    </x-slot:head>
    <div class="pickup-page pickup-staff">
        <div>
            <a class="pickup-button pickup-button--secondary" href="{{ route('back-office.pickups.index', in_array($order->status, [OrderStatus::Served, OrderStatus::Cancelled], true) ? ['stage' => 'finished'] : []) }}">
                กลับคิวกลับบ้าน
            </a>
        </div>
        <header class="pickup-heading">
            <div><h1>กลับบ้าน {{ $order->pickupNumber() }}</h1><p class="pickup-muted">ออเดอร์ #{{ $order->id }} · รับและชำระที่ร้าน</p></div>
            <span class="pickup-state">{{ $order->status->pickupLabel() }}</span>
        </header>
        @if (session('pickup_notice') || session('order_notice'))
            <p class="pickup-feedback" role="status">{{ session('pickup_notice') ?? session('order_notice') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p class="pickup-error" role="alert">{{ $error }}</p>
        @endforeach

        <div class="pickup-workspace">
            <section class="pickup-card" aria-labelledby="pickup-order-items">
                <h2 id="pickup-order-items">รายการอาหาร</h2>
                @include('orders.pickup-items', ['canAdjustItems' => $quote && ! $payment])
                <p class="pickup-total"><span>ยอดอาหาร</span><strong>{{ CheckoutQuote::baht($order->chargedTotalSatang()) }} บาท</strong></p>
                @if ($cancellations->isNotEmpty())
                    <details class="pickup-adjustment">
                        <summary>ประวัติการตัดรายการ ({{ $cancellations->count() }})</summary>
                        <ul class="pickup-items" role="list">
                            @foreach ($cancellations as $cancellation)
                                <li>
                                    <div>
                                        <strong>{{ $cancellation->orderItem->menu_item_name }} · ตัดออก {{ $cancellation->quantity }} · {{ $cancellation->reason->label() }}</strong>
                                        @if ($cancellation->before_preparation !== null)
                                            <small>{{ $cancellation->before_preparation ? 'ก่อนเริ่มทำ' : 'หลังเริ่มทำ' }}</small>
                                        @endif
                                        <small>{{ $cancellation->cancelled_by_name ?? 'ไม่พบชื่อผู้ปรับรายการ' }} ·
                                            <time datetime="{{ $cancellation->created_at->toIso8601String() }}">{{ $cancellation->created_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time>
                                        </small>
                                    </div>
                                    <span>{{ CheckoutQuote::baht($cancellation->quantity * $cancellation->orderItem->unit_price_satang) }} บาท</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>

            @if ($payment)
                <section class="pickup-card" aria-labelledby="pickup-paid">
                    <h2 id="pickup-paid">รับชำระและส่งมอบแล้ว</h2>
                    <dl class="pickup-details">
                        <div><dt>วิธีชำระ</dt><dd>{{ $payment->payment_method === PaymentMethod::Cash ? 'เงินสด' : 'โอน QR' }}</dd></div>
                        <div><dt>ยอดสุทธิ</dt><dd>{{ CheckoutQuote::baht($payment->net_satang) }} บาท</dd></div>
                        @if ($payment->cash_received_satang !== null)
                            <div><dt>เงินสดที่รับ</dt><dd>{{ CheckoutQuote::baht($payment->cash_received_satang) }} บาท</dd></div>
                            <div><dt>เงินทอน</dt><dd>{{ CheckoutQuote::baht($payment->cash_received_satang - $payment->net_satang) }} บาท</dd></div>
                        @endif
                        <div><dt>ผู้คิดเงิน</dt><dd>{{ $payment->confirmer?->backOfficeDisplayName() ?? 'ไม่พบชื่อผู้คิดเงิน' }}</dd></div>
                    </dl>
                </section>
            @elseif ($quote)
                <section class="pickup-card" aria-labelledby="pickup-checkout">
                    <h2 id="pickup-checkout">รับชำระและส่งมอบ</h2>
                    <p class="pickup-total"><span>ยอดที่ต้องรับ</span><strong>{{ CheckoutQuote::baht($quote->netSatang()) }} บาท</strong></p>
                    @if ($quote->netSatang() > 0)
                        @if ($qrUrl || $paymentSettings->hasBankAccount())
                            <details class="pickup-transfer">
                                <summary>{{ $qrUrl ? ($paymentSettings->hasBankAccount() ? 'แสดง QR และบัญชีรับโอน' : 'แสดง QR ของร้าน') : 'แสดงบัญชีรับโอน' }}</summary>
                                <x-payment-qr :quote="$quote" :qr-url="$qrUrl" :transfer-account="$paymentSettings" />
                            </details>
                        @else
                            <p class="pickup-muted">ร้านยังไม่ได้ตั้งค่า QR หรือบัญชีรับโอน พนักงานเลือกชำระด้วยเงินสดได้</p>
                        @endif
                    @else
                        <p class="pickup-muted">ยอดสุทธิ 0.00 บาท กรอกยอดรับ 0 บาทเพื่อบันทึกการส่งมอบ</p>
                    @endif
                    <form class="pickup-form" action="{{ route('back-office.pickups.confirm', $order) }}" method="post">
                        @csrf
                        <input type="hidden" name="quote_version" value="{{ $quote->version() }}">
                        <label>วิธีชำระ
                            <select name="payment_method" required>
                                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>เงินสด</option>
                                <option value="qr" @selected(old('payment_method') === 'qr')>โอน QR</option>
                            </select>
                        </label>
                        <label>ยอดที่รับ (บาท)
                            <input type="text" name="received_baht" inputmode="decimal" maxlength="14" autocomplete="off"
                                pattern="[0-9]{1,11}([.][0-9]{1,2})?" value="{{ old('received_baht') }}" placeholder="0.00" required>
                        </label>
                        <button type="submit" class="pickup-button pickup-button--primary">บันทึกรับชำระและส่งมอบ</button>
                    </form>
                </section>
            @elseif ($order->status === OrderStatus::Ready)
                <section class="pickup-card" aria-labelledby="pickup-refresh">
                    <h2 id="pickup-refresh">สถานะการรับชำระเปลี่ยนแล้ว</h2>
                    <a class="pickup-button pickup-button--secondary" href="{{ route('back-office.pickups.show', $order) }}">โหลดสถานะล่าสุด</a>
                </section>
            @elseif ($next = $order->status->next())
                <section class="pickup-card" aria-labelledby="pickup-progress">
                    <h2 id="pickup-progress">อัปเดตคิว</h2>
                    @include('back-office.orders.stock-shortage')
                    <form action="{{ route('back-office.orders.update', $order) }}" method="post">
                        @csrf
                        @method('PATCH')
                        @php($action = match ($next) {
                            OrderStatus::Accepted => 'รับออเดอร์',
                            OrderStatus::Preparing => 'เริ่มเตรียม',
                            OrderStatus::Ready => 'ทำเสร็จ พร้อมรับ',
                            default => $next->pickupLabel(),
                        })
                        <button type="submit" name="status" value="{{ $next->value }}" class="pickup-button pickup-button--primary"
                            @disabled($shortages && $automaticStockPause)>{{ $shortages && ! $automaticStockPause ? 'ตรวจของแล้ว · '.$action : $action }}</button>
                    </form>
                    @if ($shortages && $automaticStockPause)
                        <a class="pickup-button pickup-button--secondary" href="{{ route('back-office.pickups.show', $order) }}">ตรวจสต็อกอีกครั้ง</a>
                    @endif
                </section>
            @endif
        </div>

        @if ($order->status->next())
            @can('cancel', $order)
                <details class="pickup-cancel">
                    <summary>ยกเลิกออเดอร์</summary>
                    <form action="{{ route('back-office.orders.cancel', $order) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <p>ยกเลิกออเดอร์กลับบ้าน {{ $order->pickupNumber() }}</p>
                        <button type="submit" class="pickup-button pickup-button--secondary">ยืนยันยกเลิก</button>
                    </form>
                </details>
            @endcan
        @endif
    </div>
</x-back-office-workspace>
