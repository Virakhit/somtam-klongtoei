@props(['quote', 'qrUrl', 'download' => false])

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
@else
    <p class="payment-inline-note">ร้านยังไม่ได้ตั้ง QR ชำระเงิน กรุณาสอบถามพนักงาน</p>
@endif
