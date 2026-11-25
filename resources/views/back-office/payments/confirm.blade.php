@use('App\Enums\PaymentMethod')

@php
    $cash = $method === PaymentMethod::Cash;
    $cashierName = auth()->user()->backOfficeDisplayName() ?? 'ไม่พบชื่อบัญชี';
@endphp

<section class="payment-panel payment-tender" aria-labelledby="payment-method-heading">
    <header class="payment-section-title">
        <span class="payment-icon"><x-back-office-icon name="wallet" /></span>
        <div>
            <h2 id="payment-method-heading">รับชำระเงิน</h2>
            <p class="payment-muted">เลือกวิธีชำระและกรอกยอดที่รับ</p>
            <p class="payment-person">บัญชีที่จะยืนยัน <strong>{{ $cashierName }}</strong></p>
        </div>
    </header>
    <nav class="payment-methods" aria-label="วิธีชำระเงิน">
        @foreach ([PaymentMethod::Qr, PaymentMethod::Cash] as $option)
            <a class="payment-action payment-method" href="{{ route('back-office.payments.index', ['session' => $selected->id, 'method' => $option->value]) }}"
                @if ($method === $option) aria-current="page" @endif>
                <x-back-office-icon :name="$option === PaymentMethod::Cash ? 'cash' : 'qr'" />
                {{ $option === PaymentMethod::Cash ? 'เงินสด' : 'โอน QR' }}
            </a>
        @endforeach
    </nav>
    @error('payment_method')
        <p class="payment-error" role="alert" tabindex="-1" data-payment-focus>{{ $message }}</p>
    @enderror

    @if (! $cash && $quote->netSatang() > 0)
        @if ($qrUrl || $paymentSettings->hasBankAccount())
            <details class="payment-shop-qr">
                <summary>
                    {{ $qrUrl ? ($paymentSettings->hasBankAccount() ? 'แสดง QR และบัญชีรับโอน' : 'แสดง QR ของร้าน') : 'แสดงบัญชีรับโอน' }}
                    <x-back-office-icon name="chevron" />
                </summary>
                <x-payment-qr :quote="$quote" :qr-url="$qrUrl" :transfer-account="$paymentSettings" />
            </details>
        @else
            <p class="payment-inline-note">ร้านยังไม่ได้ตั้ง QR ชำระเงิน พนักงานยังตรวจยอดโอนที่ได้รับแล้วหรือเลือกเงินสดได้</p>
        @endif
    @endif

    <form id="payment-confirm" class="payment-form" method="post" action="{{ route('back-office.payments.confirm', $selected) }}"
        data-payment-confirm data-total="{{ $quote->netSatang() }}" data-method="{{ $method->value }}">
        @csrf
        <input type="hidden" name="payment_method" value="{{ $method->value }}">
        <input type="hidden" name="quote_version" value="{{ $quote->version() }}">

        @if ($quote->netSatang() > 0 || $cash)
            <div class="payment-field">
                <label for="received-baht">{{ $cash ? 'เงินสดที่รับ' : 'ยอดโอนที่ตรวจแล้ว' }} (บาท)</label>
                <input id="received-baht" name="received_baht" type="text" inputmode="decimal" maxlength="14"
                    autocomplete="off" placeholder="0.00" pattern="[0-9]{1,11}([.][0-9]{1,2})?" required
                    aria-describedby="{{ $cash ? '' : 'payment-help ' }}payment-feedback @error('received_baht') amount-error @enderror"
                    @error('received_baht') aria-invalid="true" data-payment-focus @enderror>
                @unless ($cash)
                    <p id="payment-help" class="payment-muted">ตรวจเงินเข้าบัญชีร้าน แล้วกรอกยอดที่ได้รับจริง</p>
                @endunless
                @error('received_baht')
                    <p id="amount-error" class="payment-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            @if ($cash)
                <div class="payment-keypad-grid" data-keypad role="group" aria-label="แป้นตัวเลข" hidden>
                    @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '0'] as $key)
                        <button type="button" data-key="{{ $key }}">{{ $key }}</button>
                    @endforeach
                    <button type="button" data-key="ลบ" aria-label="ลบตัวเลขล่าสุด"><x-back-office-icon name="backspace" /></button>
                </div>
            @endif
            <output class="payment-feedback" id="payment-feedback" for="received-baht" role="status" aria-live="polite" hidden>
                @if ($cash)<x-back-office-icon name="coins" />@endif
                <span data-feedback-message></span><strong data-feedback-amount></strong>
            </output>
        @else
            <input type="hidden" name="received_baht" value="0">
            <p class="payment-inline-note">ยอดสุทธิ 0.00 บาท ไม่ต้องโอนเงิน</p>
        @endif

        <label class="payment-review-fallback" data-review-fallback>
            <input type="checkbox" required>
            <span>ตรวจโต๊ะ วิธีชำระ และยอดรับแล้ว การบันทึกจะปิดรอบโต๊ะนี้</span>
        </label>
        <button class="payment-action payment-action--primary" type="submit" data-review-trigger>
            <x-back-office-icon name="check-circle" /> <span data-review-label>ยืนยันชำระเงินและปิดรอบโต๊ะ</span>
        </button>
    </form>

    <dialog class="payment-dialog" aria-labelledby="payment-review-heading" aria-describedby="payment-review-note" data-payment-review>
        <h2 id="payment-review-heading">ทวนก่อนปิดรอบโต๊ะ</h2>
        <p id="payment-review-note" class="payment-muted">เมื่อยืนยัน ระบบจะบันทึกการชำระและปิดรอบนี้</p>
        <dl class="payment-amounts">
            <div><dt>รอบโต๊ะ</dt><dd>{{ $selected->table->name }} · #{{ $selected->id }}</dd></div>
            <div><dt>บัญชีที่จะยืนยัน</dt><dd class="payment-person">{{ $cashierName }}</dd></div>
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
