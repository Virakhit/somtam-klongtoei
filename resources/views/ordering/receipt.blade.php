@extends('customer.layout', ['title' => 'ใบสรุปการชำระเงิน'])

@section('customer-head')
    <link rel="stylesheet" href="{{ asset('css/closed-round-receipt.css') }}">
    <script src="{{ asset('js/closed-round-receipt.js') }}" defer></script>
@endsection

@section('content')
    <div class="round-receipt" data-receipt-export="{{ route('ordering.receipts.export', $token, absolute: false) }}">
        <div class="round-receipt__actions">
            <a class="customer-link" href="{{ route('ordering.orders.thanks', $token) }}">กลับหน้าขอบคุณ</a>
            <button type="button" class="customer-button customer-button--primary" data-receipt-button hidden>บันทึกเป็นรูป</button>
        </div>
        <noscript><p class="round-receipt__status">เปิด JavaScript เพื่อบันทึกเป็นรูป หรือใช้เมนูพิมพ์ของเบราว์เซอร์เพื่อเก็บบิล</p></noscript>
        <p class="round-receipt__status" role="status" aria-live="polite" data-receipt-status hidden></p>
        <div class="round-receipt__result" data-receipt-result hidden></div>

        <article class="round-receipt__paper" aria-labelledby="customer-title">
            <header class="round-receipt__brand">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" width="52" height="52" alt="" data-receipt-logo>
                <div>
                    <p>{{ $receipt['shop'] }}</p>
                    <h1 id="customer-title">ใบสรุปการชำระเงิน</h1>
                </div>
            </header>

            <div class="round-receipt__body">
                <div class="round-receipt__paid"><strong>ชำระแล้ว</strong><strong>{{ $receipt['paid'] }}</strong></div>

                <dl class="round-receipt__facts">
                    <div><dt>โต๊ะ</dt><dd>{{ $receipt['table'] }}</dd></div>
                    <div><dt>เลขอ้างอิงบิล</dt><dd>#{{ $receipt['reference'] }}</dd></div>
                    <div><dt>วิธีชำระ</dt><dd>{{ $receipt['method'] }}</dd></div>
                    <div><dt>ชำระเมื่อ</dt><dd>{{ $receipt['confirmedAt'] }}</dd></div>
                </dl>

                <table class="round-receipt__items">
                    <caption>รายการอาหารของรอบโต๊ะ</caption>
                    <thead><tr><th scope="col">รายการ</th><th scope="col">จำนวน</th><th scope="col">ราคา</th></tr></thead>
                    <tbody>
                        @foreach ($receipt['items'] as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item['name'] }}</strong>
                                    @if ($item['options'])
                                        <ul class="round-receipt__options" aria-label="ตัวเลือกของ {{ $item['name'] }}">
                                            @foreach ($item['options'] as $option)
                                                <li>{{ $option }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if (isset($item['cancelledQuantity']))
                                        <small class="round-receipt__adjustment">สั่ง {{ $item['quantity'] + $item['cancelledQuantity'] }} · ตัดออก {{ $item['cancelledQuantity'] }}</small>
                                    @endif
                                </td>
                                <td>{{ $item['quantity'] }}</td>
                                <td>{{ $item['amount'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <dl class="round-receipt__totals">
                    @foreach ($receipt['totals'] as $total)
                        <div><dt>{{ $total['label'] }}</dt><dd>{{ $total['amount'] }}</dd></div>
                    @endforeach
                    <div class="round-receipt__net"><dt>ยอดชำระสุทธิ</dt><dd>{{ $receipt['paid'] }}</dd></div>
                    @foreach ($receipt['cash'] as $total)
                        <div><dt>{{ $total['label'] }}</dt><dd>{{ $total['amount'] }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </article>
    </div>
@endsection
