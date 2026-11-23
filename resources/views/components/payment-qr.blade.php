@props(['quote', 'qrUrl'])

@if ($quote->orderCount === 0)
    <p>รอบนี้ยังไม่มีออเดอร์ที่คิดเงินได้</p>
@elseif ($quote->netSatang() === 0)
    <p>ยอดสุทธิ 0.00 บาท ไม่ต้องโอนเงิน</p>
@elseif ($qrUrl)
    <figure class="payment-qr">
        <img src="{{ $qrUrl }}" width="224" height="224" alt="QR รับเงินของ{{ $shopProfile->displayName() }}" referrerpolicy="no-referrer">
        <figcaption>สแกน แล้วกรอกยอด {{ $quote::baht($quote->netSatang()) }} บาทในแอปธนาคาร</figcaption>
    </figure>
@else
    <p>ร้านยังไม่ได้ตั้ง QR ชำระเงิน กรุณาสอบถามพนักงาน</p>
@endif
