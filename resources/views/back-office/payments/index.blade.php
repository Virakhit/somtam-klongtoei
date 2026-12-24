@use('App\Enums\PaymentMethod')
@use('App\Services\Payments\CheckoutQuote')

<x-back-office-workspace title="คิดเงินประจำโต๊ะ" body-class="payment-staff-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-payments.css') }}">
        <script src="{{ asset('js/back-office-payments.js') }}" defer></script>
    </x-slot:head>
    <x-slot:breadcrumb>
        <li>
            <x-back-office-icon name="chevron" class="workspace-context__separator" />
            <a href="{{ route('back-office.payments.index') }}">ชำระเงิน</a>
        </li>
    </x-slot:breadcrumb>

    <div class="payment-ui payment-staff">
        <header class="payment-page-heading">
            <span class="payment-icon payment-icon--hero"><x-back-office-icon name="card" /></span>
            <div>
                <h1>คิดเงินประจำโต๊ะ</h1>
                <p class="payment-muted">ตรวจรายการอาหารและรับชำระเงินสำหรับรอบโต๊ะที่เลือก</p>
            </div>
        </header>

        @if (session('payment_status'))
            <p class="payment-notice payment-notice--success" role="status" tabindex="-1" data-payment-focus>{{ session('payment_status') }}</p>
        @endif
        @error('checkout')
            <p class="payment-notice payment-notice--error" role="alert" tabindex="-1" data-payment-focus>{{ $message }}</p>
        @enderror
        @error('item_cancellation')
            <p class="payment-notice payment-notice--error" role="alert" tabindex="-1" data-payment-focus>{{ $message }}</p>
        @enderror

        <div class="payment-counter">
            @if ($rounds->isNotEmpty())
                <details class="payment-rounds payment-panel" data-payment-rounds open>
                    <summary>
                        <span class="payment-icon payment-icon--small"><x-back-office-icon name="layers" /></span>
                        <span class="payment-rounds-title">เลือกรอบโต๊ะ <small class="payment-muted">เลือกโต๊ะที่ต้องการคิดเงิน</small></span>
                        <x-back-office-icon name="chevron" class="payment-rounds-chevron" />
                    </summary>
                    <nav aria-label="รอบโต๊ะที่เปิดอยู่">
                        <ul>
                            @foreach ($rounds as $round)
                                <li>
                                    <a href="{{ route('back-office.payments.index', ['session' => $round->getKey()]) }}"
                                        @if (($selected?->is($round) || $shownPayment?->table_session_id === $round->id)) aria-current="true" @endif>
                                        <strong>{{ $round->table->name }}</strong>
                                        <small>รอบ #{{ $round->getKey() }} @if ($round->hasPayment()) · ชำระแล้ว @endif</small>
                                        @if ($selected?->is($round))
                                            <x-back-office-icon name="check-circle" class="payment-round-selected" />
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                </details>
            @endif

            <section class="payment-panel payment-ticket" aria-labelledby="checkout-heading">
                @if ($selected && $quote)
                    <header class="payment-ticket-heading">
                        <div class="payment-section-title">
                            <span class="payment-icon"><x-back-office-icon name="cutlery" /></span>
                            <div>
                                <h2 id="checkout-heading">รายการอาหารของโต๊ะ</h2>
                                <p class="payment-muted">{{ $selected->table->name }} <span aria-hidden="true">|</span> รอบ #{{ $selected->getKey() }}</p>
                            </div>
                        </div>
                        <span class="payment-state {{ $quote->orderCount ? 'payment-state--waiting' : '' }}">
                            <x-back-office-icon name="clock" />
                            {{ $quote->orderCount ? 'ยังไม่รับชำระเงิน' : 'ยังไม่มีออเดอร์' }}
                        </span>
                    </header>

                    @if ($quote->orderCount > 0)
                        @include('back-office.payments.items', ['orders' => $quote->orders])
                        <section class="payment-ticket-column payment-summary" aria-labelledby="round-summary-heading">
                            <h3 id="round-summary-heading" class="payment-section-title">
                                <span class="payment-icon payment-icon--small"><x-back-office-icon name="receipt" /></span> สรุปยอด
                            </h3>
                            <dl class="payment-amounts">
                                <div><dt>ยอดก่อนส่วนลด</dt><dd>{{ CheckoutQuote::baht($quote->subtotalSatang) }} บาท</dd></div>
                                <div>
                                    <dt>ส่วนลด @if ($quote->promotionName)<span class="payment-promo">{{ $quote->promotionName }}</span>@endif</dt>
                                    <dd>{{ $quote->discountSatang > 0 ? '−' : '' }}{{ CheckoutQuote::baht($quote->discountSatang) }} บาท</dd>
                                </div>
                                <div class="payment-total"><dt>ยอดสุทธิ</dt><dd>{{ CheckoutQuote::baht($quote->netSatang()) }} บาท</dd></div>
                            </dl>
                        </section>
                    @else
                        <div class="payment-ticket-column payment-blank">
                            <h3>รอบนี้ยังไม่มีออเดอร์ที่คิดเงินได้</h3>
                            <p>เมื่อมีออเดอร์ในรอบนี้ ให้เปิดสรุปยอดอีกครั้ง</p>
                            <a class="payment-action payment-action--quiet" href="{{ route('back-office.payments.index', ['session' => $selected->id]) }}">อัปเดตยอด</a>
                        </div>
                        <form class="payment-ticket-column payment-field" method="post" action="{{ route('back-office.payments.close-without-payment', $selected) }}">
                            @csrf
                            <label for="close-reason">เหตุผลที่ปิดรอบโดยไม่รับชำระ</label>
                            <input type="text" name="close_reason" id="close-reason" maxlength="500" required
                                value="{{ is_string(old('close_reason')) ? old('close_reason') : '' }}"
                                @error('close_reason') aria-invalid="true" aria-describedby="close-reason-error" @enderror>
                            @error('close_reason')
                                <p class="payment-notice payment-notice--error" id="close-reason-error" role="alert">{{ $message }}</p>
                            @enderror
                            <button type="submit" class="payment-action payment-action--secondary">ปิดรอบโดยไม่รับชำระ</button>
                        </form>
                    @endif
                    @includeWhen($quote->cancellations->isNotEmpty(), 'back-office.payments.cancellations', ['cancellations' => $quote->cancellations])
                @elseif ($shownPayment)
                    @php($paidCash = $shownPayment->payment_method === PaymentMethod::Cash)
                    <header class="payment-ticket-heading">
                        <div>
                            <h2 id="checkout-heading">{{ $shownPayment->tableSession->table->name }}</h2>
                            <p class="payment-muted">รอบ #{{ $shownPayment->table_session_id }}</p>
                        </div>
                        <span class="payment-state payment-state--paid">
                            {{ $shownPayment->tableSession->closed_at ? 'ยืนยันแล้ว · ปิดรอบแล้ว' : 'ยืนยันแล้ว · รอเสิร์ฟให้ครบ' }}
                        </span>
                    </header>
                    <div class="payment-ticket-column payment-receipt">
                        <dl class="payment-amounts">
                            <div><dt>วิธีชำระ</dt><dd>{{ $paidCash ? 'เงินสด' : 'โอน QR' }}</dd></div>
                            <div class="payment-total"><dt>ยอดสุทธิ</dt><dd>{{ CheckoutQuote::baht($shownPayment->net_satang) }} บาท</dd></div>
                            @if ($paidCash && $shownPayment->cash_received_satang !== null)
                                <div><dt>เงินสดที่รับ</dt><dd>{{ CheckoutQuote::baht($shownPayment->cash_received_satang) }} บาท</dd></div>
                                <div><dt>เงินทอน</dt><dd>{{ CheckoutQuote::baht($shownPayment->cash_received_satang - $shownPayment->net_satang) }} บาท</dd></div>
                            @endif
                            <div><dt>ผู้คิดเงิน</dt><dd class="payment-person">{{ $shownPayment->confirmer?->backOfficeDisplayName() ?? 'ไม่พบชื่อผู้คิดเงิน' }}</dd></div>
                            <div>
                                <dt>เวลายืนยัน</dt>
                                <dd><time datetime="{{ $shownPayment->confirmed_at->toIso8601String() }}">{{ $shownPayment->confirmed_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time></dd>
                            </div>
                        </dl>
                        @if ($rounds->isNotEmpty())
                            <a class="payment-action payment-action--secondary" href="{{ route('back-office.payments.index') }}">กลับไปคิดเงินโต๊ะอื่น</a>
                        @endif
                    </div>
                    @includeWhen($shownCancellations->isNotEmpty(), 'back-office.payments.cancellations', ['cancellations' => $shownCancellations])
                @elseif ($unpaidClosedRound)
                    <header class="payment-ticket-heading">
                        <div>
                            <h2 id="checkout-heading">{{ $unpaidClosedRound->table->name }}</h2>
                            <p class="payment-muted">รอบ #{{ $unpaidClosedRound->id }}</p>
                        </div>
                        <span class="payment-state">ปิดรอบโดยไม่รับชำระแล้ว</span>
                    </header>
                    <div class="payment-ticket-column payment-receipt">
                        <dl class="payment-amounts">
                            <div><dt>ผู้ปิดรอบ</dt><dd>{{ $unpaidClosedRound->unpaidClosure->closer->backOfficeDisplayName() }}</dd></div>
                            <div><dt>เวลาปิด</dt><dd><time datetime="{{ $unpaidClosedRound->closed_at->toIso8601String() }}">{{ $unpaidClosedRound->closed_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time></dd></div>
                            <div><dt>เหตุผล</dt><dd class="payment-person">{{ $unpaidClosedRound->unpaidClosure->reason }}</dd></div>
                        </dl>
                        <a class="payment-action payment-action--secondary" href="{{ route('back-office.payments.index') }}">กลับไปหน้าเลือกโต๊ะ</a>
                    </div>
                @else
                    <div class="payment-ticket-column payment-blank">
                        <h2 id="checkout-heading">{{ $rounds->isEmpty() ? 'ขณะนี้ไม่มีรอบโต๊ะที่เปิดอยู่' : 'ไม่พบรอบโต๊ะที่เปิดอยู่สำหรับรายการนี้' }}</h2>
                        <p>{{ $rounds->isEmpty() ? 'ดูการชำระเงินที่ยืนยันแล้วได้จากรายการด้านล่าง' : 'เลือกรอบที่เปิดอยู่เพื่อดูยอด หรือดูรายการที่ยืนยันแล้วด้านล่าง' }}</p>
                        @if ($rounds->isEmpty() && Route::has('back-office.tables.index'))
                            <a class="payment-action payment-action--secondary" href="{{ route('back-office.tables.index') }}">ไปหน้าโต๊ะและ QR</a>
                        @endif
                    </div>
                @endif
            </section>

            @if ($selected && $quote?->orderCount > 0)
                @if ($quote->stockWarning)
                    <p class="payment-notice payment-notice--error" role="alert">{{ $quote->stockWarning }}</p>
                @else
                    @include('back-office.payments.confirm')
                @endif
            @endif
        </div>

        @include('back-office.payments.history')
    </div>
</x-back-office-workspace>
