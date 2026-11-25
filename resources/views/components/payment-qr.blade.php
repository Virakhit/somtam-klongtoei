@props(['quote', 'qrUrl', 'transferAccount'])

@if ($qrUrl)
    <figure class="payment-qr">
        <img src="{{ $qrUrl }}" width="224" height="224" alt="QR รับเงินของ{{ $shopProfile->displayName() }}" referrerpolicy="no-referrer">
        <figcaption>สแกน QR แล้วกรอกยอด {{ $quote::baht($quote->netSatang()) }} บาทในแอปธนาคาร</figcaption>
    </figure>
@endif

@if ($transferAccount->hasBankAccount())
    <div class="payment-bank-account">
        <h3>โอนเข้าบัญชีธนาคาร</h3>
        <dl class="payment-amounts">
            <div><dt>ธนาคาร</dt><dd style="overflow-wrap: anywhere">{{ $transferAccount->bank_name }}</dd></div>
            <div><dt>ชื่อบัญชี</dt><dd style="overflow-wrap: anywhere">{{ $transferAccount->account_holder }}</dd></div>
            <div><dt>เลขบัญชี</dt><dd><bdi>{{ $transferAccount->account_number }}</bdi></dd></div>
        </dl>
    </div>
@endif
