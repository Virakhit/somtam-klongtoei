<x-back-office-workspace title="คิดเงินและยืนยันยอดโอน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-payments.css') }}">
    </x-slot:head>

    <div class="payments-page">
        <header class="workspace-heading">
            <div>
                <h1>คิดเงินและยืนยันยอดโอน</h1>
                <p>ตรวจยอดของรอบโต๊ะก่อนยืนยันและปิดรอบ</p>
            </div>
        </header>

        @if (session('payment_status'))
            <p class="payments-notice payments-notice--success" role="status">{{ session('payment_status') }}</p>
        @endif
        @error('checkout')
            <p class="payments-notice payments-notice--error" role="alert">{{ $message }}</p>
        @enderror

        <div class="payments-workspace">
            <nav class="payments-card payments-rounds" aria-labelledby="active-rounds-heading">
                <h2 id="active-rounds-heading">รอบโต๊ะที่เปิดอยู่</h2>
                @forelse ($rounds as $round)
                    <a class="payments-round" href="{{ route('back-office.payments.index', ['session' => $round->getKey()]) }}"
                        @if ($selected?->is($round)) aria-current="true" @endif>
                        <strong>{{ $round->table->name }}</strong>
                        <span>รอบ #{{ $round->getKey() }}</span>
                    </a>
                @empty
                    <p>ขณะนี้ไม่มีรอบโต๊ะที่เปิดอยู่</p>
                @endforelse
            </nav>

            @if ($selected && $quote)
                <section class="payments-card" aria-labelledby="checkout-heading">
                    <h2 id="checkout-heading">{{ $selected->table->name }} · รอบ #{{ $selected->getKey() }}</h2>
                    <div class="payments-checkout">
                        <div>
                            <dl class="payments-totals">
                                <div><dt>ออเดอร์ที่คิดเงิน</dt><dd>{{ $quote->orderCount }} ออเดอร์</dd></div>
                                <div><dt>ยอดก่อนส่วนลด</dt><dd>{{ $quote::baht($quote->subtotalSatang) }} บาท</dd></div>
                                <div><dt>{{ $quote->promotionName ? 'ส่วนลด · '.$quote->promotionName : 'ส่วนลด' }}</dt><dd>{{ $quote::baht($quote->discountSatang) }} บาท</dd></div>
                                <div class="payments-totals__net"><dt>ยอดสุทธิ</dt><dd>{{ $quote::baht($quote->netSatang()) }} บาท</dd></div>
                            </dl>

                            @if ($quote->orderCount > 0)
                                <form class="payments-confirm" method="post"
                                    action="{{ route('back-office.payments.confirm', $selected) }}">
                                    @csrf
                                    <input type="hidden" name="quote_version" value="{{ $quote->version() }}">
                                    @if ($quote->netSatang() > 0)
                                        <label for="received-baht">ยอดโอนที่ตรวจแล้ว (บาท)</label>
                                        <input id="received-baht" name="received_baht" type="text" inputmode="decimal" maxlength="14"
                                            required aria-describedby="transfer-help @error('received_baht') transfer-error @enderror"
                                            @error('received_baht') aria-invalid="true" @enderror>
                                        <p id="transfer-help">ตรวจสอบยอดที่ร้านได้รับก่อนกดยืนยัน</p>
                                        @error('received_baht')
                                            <p id="transfer-error" class="field-error" role="alert">{{ $message }}</p>
                                        @enderror
                                    @else
                                        <input type="hidden" name="received_baht" value="0">
                                    @endif
                                    <button class="payments-button" type="submit">ยืนยันยอดและปิดรอบโต๊ะ</button>
                                </form>
                            @endif
                        </div>

                        <div class="payments-qr-panel">
                            <h3>ชำระเงินด้วย QR ของร้าน</h3>
                            <x-payment-qr :quote="$quote" :qr-url="$qrUrl" />
                        </div>
                    </div>
                </section>
            @elseif ($rounds->isNotEmpty())
                <section class="payments-card">
                    <h2>รอบโต๊ะนี้ปิดแล้ว</h2>
                    <p>เลือกรอบโต๊ะที่เปิดอยู่เพื่อคิดเงิน</p>
                </section>
            @endif
        </div>

        <section class="payments-card" aria-labelledby="payment-history-heading">
            <h2 id="payment-history-heading">รายการยืนยันล่าสุด</h2>
            @if ($recentPayments->isEmpty())
                <p>ยังไม่มีรายการยืนยันยอด</p>
            @else
                <div class="payments-records" tabindex="0" role="region" aria-labelledby="payment-history-heading">
                    <table class="workspace-data-table" aria-labelledby="payment-history-heading">
                        <thead>
                            <tr>
                                <th scope="col">รอบโต๊ะ</th>
                                <th scope="col" class="workspace-number">ยอดสุทธิ (บาท)</th>
                                <th scope="col" class="workspace-number">ส่วนลด (บาท)</th>
                                <th scope="col">ผู้ยืนยัน</th>
                                <th scope="col">เวลายืนยัน</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentPayments as $payment)
                                <tr>
                                    <th scope="row">{{ $payment->tableSession->table->name }} · #{{ $payment->table_session_id }}</th>
                                    <td class="workspace-number">{{ App\Services\Payments\CheckoutQuote::baht($payment->net_satang) }}</td>
                                    <td class="workspace-number">{{ App\Services\Payments\CheckoutQuote::baht($payment->discount_satang) }}</td>
                                    <td>{{ $payment->confirmer->name }}</td>
                                    <td><time datetime="{{ $payment->confirmed_at->toIso8601String() }}">{{ $payment->confirmed_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-back-office-workspace>
