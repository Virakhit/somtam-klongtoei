@use('App\Enums\PaymentMethod')

@php($cash = $method === PaymentMethod::Cash)

<section class="payment-ticket-column payment-tender" aria-labelledby="payment-method-heading">
    <h3 id="payment-method-heading">รับชำระเงิน</h3>
    <nav class="payment-methods" aria-label="วิธีชำระเงิน">
        @foreach (PaymentMethod::cases() as $option)
            <a class="payment-action payment-method" href="{{ route('back-office.payments.index', ['session' => $selected->id, 'method' => $option->value]) }}"
                @if ($method === $option) aria-current="page" @endif>
                {{ $option === PaymentMethod::Cash ? 'เงินสด' : 'โอน QR' }}
            </a>
        @endforeach
    </nav>
    @error('payment_method')
        <p class="payment-error" role="alert" tabindex="-1" data-payment-focus>{{ $message }}</p>
    @enderror

    <form id="payment-confirm" class="payment-form" method="post" action="{{ route('back-office.payments.confirm', $selected) }}"
        data-payment-confirm data-total="{{ $quote->netSatang() }}" data-method="{{ $method->value }}">
        @csrf
        <input type="hidden" name="payment_method" value="{{ $method->value }}">
        <input type="hidden" name="quote_version" value="{{ $quote->version() }}">

        @if ($quote->netSatang() > 0 || $cash)
            <div class="payment-field">
                <label for="received-baht">{{ $cash ? 'เงินสดที่รับ' : 'ยอดโอนที่ตรวจแล้ว' }} (บาท)</label>
                <input id="received-baht" name="received_baht" type="text" inputmode="decimal" maxlength="14"
                    autocomplete="off" pattern="[0-9]{1,11}([.][0-9]{1,2})?" required
                    aria-describedby="payment-help payment-feedback @error('received_baht') amount-error @enderror"
                    @error('received_baht') aria-invalid="true" data-payment-focus @enderror>
                <p id="payment-help" class="payment-muted">{{ $cash ? 'กรอกจำนวนเงินที่ลูกค้าส่งให้' : 'ตรวจเงินเข้าบัญชีร้าน แล้วกรอกยอดที่ได้รับจริง' }}</p>
                @error('received_baht')
                    <p id="amount-error" class="payment-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            @if ($cash)
                <details class="payment-keypad" data-keypad hidden>
                    <summary>เปิดแป้นตัวเลข <x-back-office-icon name="chevron" /></summary>
                    <div class="payment-keypad-grid">
                        @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '0', 'ลบ'] as $key)
                            <button type="button" data-key="{{ $key }}">{{ $key }}</button>
                        @endforeach
                    </div>
                </details>
            @endif
            <output class="payment-feedback" id="payment-feedback" for="received-baht" role="status" aria-live="polite" hidden></output>
        @else
            <input type="hidden" name="received_baht" value="0">
            <p class="payment-inline-note">ยอดสุทธิ 0.00 บาท ไม่ต้องโอนเงิน</p>
        @endif

        <label class="payment-review-fallback" data-review-fallback>
            <input type="checkbox" required>
            <span>ตรวจโต๊ะ วิธีชำระ และยอดรับแล้ว การบันทึกจะปิดรอบโต๊ะนี้</span>
        </label>
        <button class="payment-action payment-action--primary" type="submit" data-review-trigger>ยืนยันชำระเงินและปิดรอบโต๊ะ</button>
    </form>

    <dialog class="payment-dialog" aria-labelledby="payment-review-heading" aria-describedby="payment-review-note" data-payment-review>
        <h2 id="payment-review-heading">ทวนก่อนปิดรอบโต๊ะ</h2>
        <p id="payment-review-note" class="payment-muted">เมื่อยืนยัน ระบบจะบันทึกการชำระและปิดรอบนี้</p>
        <dl class="payment-amounts">
            <div><dt>รอบโต๊ะ</dt><dd>{{ $selected->table->name }} · #{{ $selected->id }}</dd></div>
            <div><dt>วิธีชำระ</dt><dd>{{ $cash ? 'เงินสด' : 'โอน QR' }}</dd></div>
            <div><dt>ยอดสุทธิ</dt><dd>{{ $quote::baht($quote->netSatang()) }} บาท</dd></div>
            <div><dt>{{ $cash ? 'เงินสดที่รับ' : 'ยอดโอนที่ตรวจแล้ว' }}</dt><dd data-review-received></dd></div>
            @if ($cash)
                <div class="payment-total"><dt>เงินทอน</dt><dd data-review-change></dd></div>
            @endif
        </dl>
        <div class="payment-dialog-actions">
            <button type="button" class="payment-action payment-action--secondary" data-review-cancel autofocus>กลับไปแก้ยอด</button>
            <button type="button" class="payment-action payment-action--primary" data-review-confirm>ยืนยันและปิดรอบ</button>
        </div>
        <p class="payment-muted" role="status" data-review-pending hidden>กำลังบันทึกการชำระเงิน…</p>
    </dialog>
</section>
