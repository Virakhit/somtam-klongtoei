@props(['quote', 'qrUrl', 'download' => false])

@php
    $payable = $quote->orderCount > 0 && $quote->netSatang() > 0;
    $transferAccount = $payable ? \App\Models\ShopPaymentSetting::current() : null;
@endphp

@if ($quote->orderCount === 0)
    <p>รอบนี้ยังไม่มีออเดอร์ที่คิดเงินได้</p>
@elseif ($quote->netSatang() === 0)
    <p>ยอดสุทธิ 0.00 บาท ไม่ต้องโอนเงิน</p>
@elseif ($qrUrl)
    <figure class="payment-qr">
        <img src="{{ $qrUrl }}" width="224" height="224" alt="QR รับเงินของ{{ $shopProfile->displayName() }}" referrerpolicy="no-referrer">
        <figcaption>สแกน QR แล้วกรอกยอด {{ $quote::baht($quote->netSatang()) }} บาทในแอปธนาคาร</figcaption>
    </figure>
    @if ($download)
        <a class="payment-action payment-action--primary payment-qr-download" href="{{ $qrUrl }}" download referrerpolicy="no-referrer">บันทึกภาพ QR</a>
    @endif
@elseif (! $transferAccount?->hasBankAccount())
    <p class="payment-inline-note">ร้านยังไม่ได้ตั้ง QR ชำระเงิน กรุณาสอบถามพนักงาน</p>
@endif

@if ($transferAccount?->hasBankAccount())
    <div class="payment-bank-account">
        <h3>โอนเข้าบัญชีธนาคาร</h3>
        <dl class="payment-amounts">
            <div><dt>ธนาคาร</dt><dd style="overflow-wrap: anywhere">{{ $transferAccount->bank_name }}</dd></div>
            <div><dt>ชื่อบัญชี</dt><dd style="overflow-wrap: anywhere">{{ $transferAccount->account_holder }}</dd></div>
            <div><dt>เลขบัญชี</dt><dd><bdi>{{ $transferAccount->account_number }}</bdi></dd></div>
        </dl>
        @unless ($qrUrl)
            <p class="payment-inline-note">โอนยอด {{ $quote::baht($quote->netSatang()) }} บาท แล้วแจ้งพนักงานตรวจยอดก่อนโอนซ้ำ</p>
        @endunless
    </div>
@endif
