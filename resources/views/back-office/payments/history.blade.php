@use('App\Enums\PaymentMethod')
@use('App\Services\Payments\CheckoutQuote')

<section class="payment-panel payment-history" aria-labelledby="payment-history-heading">
    <header class="payment-history-heading">
        <h2 id="payment-history-heading" class="payment-section-title">
            <x-back-office-icon name="history" /> รายการยืนยันล่าสุด
        </h2>
    </header>

    @if ($recentPayments->isEmpty())
        <p class="payment-muted payment-history-empty">ยังไม่มีรายการยืนยันยอด</p>
    @else
        <div class="payment-history-scroll" tabindex="0" role="region" aria-labelledby="payment-history-heading">
            <table>
                <thead>
                    <tr>
                        <th scope="col">รอบโต๊ะ</th>
                        <th scope="col">ผู้คิดเงิน</th>
                        <th scope="col">วิธีชำระ</th>
                        <th scope="col" class="payment-number">ยอดสุทธิ (บาท)</th>
                        <th scope="col" class="payment-number">ส่วนลด (บาท)</th>
                        <th scope="col">เวลายืนยัน</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentPayments as $payment)
                        <tr>
                            <th scope="row">
                                <a href="{{ route('back-office.payments.index', ['session' => $payment->table_session_id]) }}">
                                    {{ $payment->tableSession->table->name }} · #{{ $payment->table_session_id }}
                                </a>
                            </th>
                            <td class="payment-person payment-history-person">{{ $payment->confirmer?->backOfficeDisplayName() ?? 'ไม่พบชื่อผู้คิดเงิน' }}</td>
                            <td>
                                <span class="payment-history-method">
                                    <x-back-office-icon :name="$payment->payment_method === PaymentMethod::Cash ? 'cash' : 'qr'" />
                                    {{ $payment->payment_method === PaymentMethod::Cash ? 'เงินสด' : 'โอน QR' }}
                                </span>
                            </td>
                            <td class="payment-number">{{ CheckoutQuote::baht($payment->net_satang) }}</td>
                            <td class="payment-number">{{ CheckoutQuote::baht($payment->discount_satang) }}</td>
                            <td><time datetime="{{ $payment->confirmed_at->toIso8601String() }}">{{ $payment->confirmed_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
