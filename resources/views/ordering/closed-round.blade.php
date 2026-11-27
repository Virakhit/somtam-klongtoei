@extends('customer.layout', ['title' => 'ขอบคุณที่ใช้บริการ'])

@section('content')
    @php($selected = auth()->guest() ? (\App\Services\Reviews\OrderClaim::guestSelection()['orders'] ?? []) : [])
    <div class="customer-closed-round">
        <header class="customer-closed-round__hero">
            <div class="customer-closed-round__copy">
                <h1 id="customer-title">ขอบคุณที่ใช้บริการ</h1>
                <p>{{ $waitingForFood ? 'ร้านรับชำระแล้ว กำลังรอเสิร์ฟอาหารให้ครบ' : 'รอบโต๊ะนี้ปิดเรียบร้อยแล้ว' }}</p>
            </div>
            <img src="{{ asset('images/som-tam-thai.webp') }}" alt="" width="768" height="512">
        </header>

        <section class="customer-panel customer-closed-round__review" aria-labelledby="closed-receipt-title">
            <h2 id="closed-receipt-title">บิลของรอบโต๊ะ</h2>
            @if ($payment !== null)
                <p>ชำระแล้ว <strong class="customer-closed-round__paid">฿{{ number_format($payment->net_satang / 100, 2) }}</strong></p>
                @unless ($waitingForFood)
                    <p>เปิดดูรายการอาหารและบันทึกรูปได้ถึง @include('customer.partials.review-deadline')</p>
                @endunless
                <a class="customer-button customer-button--secondary" href="{{ route('ordering.receipts.show', $token) }}">ดูบิลและบันทึกรูป</a>
            @elseif ($closedWithoutPayment)
                <p>รอบนี้ปิดโดยไม่รับชำระ</p>
            @elseif (! $reviewOpen)
                <p><strong>หมดเวลาดูบิลแล้ว</strong> รูปบิลที่บันทึกไว้ยังเปิดดูได้</p>
            @else
                <p>ยังไม่พบยอดที่ยืนยัน กรุณาตรวจสอบกับพนักงาน</p>
            @endif
        </section>

        @if ($selected)
            <div class="customer-panel customer-closed-round__review">
                <p role="status">เลือกไว้ {{ count($selected) }} ออเดอร์</p>
                <a class="customer-button customer-button--primary" href="{{ route('customer.login') }}">เข้าสู่ระบบหรือสมัครสมาชิกเพื่อยืนยัน</a>
            </div>
        @endif

        @unless ($waitingForFood || $closedWithoutPayment)
        <section class="customer-panel customer-closed-round__review" aria-labelledby="closed-review-title">
            <h2 id="closed-review-title">{{ $reviewOpen ? 'รีวิวอาหารที่สั่ง' : 'หมดเวลารีวิวแล้ว' }}</h2>
            @if ($reviewOpen)
                @if ($orders->count() === 1)
                    <p>{{ $member ? 'ยืนยันเก็บออเดอร์นี้ แล้วเลือกเมนูที่ต้องการรีวิว' : 'เข้าสู่ระบบหรือสมัครสมาชิก แล้วตรวจรายการและยืนยันเพื่อรีวิว' }}</p>
                @elseif ($orders->count() > 1)
                    <p>{{ $member ? 'เก็บออเดอร์ที่สั่งจากเบราว์เซอร์นี้ แล้วเลือกเมนูที่ต้องการรีวิว' : 'เลือกออเดอร์ที่สั่งจากเบราว์เซอร์นี้ แล้วเข้าสู่ระบบหรือสมัครสมาชิกเพื่อยืนยันก่อนรีวิว' }}</p>
                @else
                    <p>{{ $member ? 'เลือกอาหารที่สั่งจากออเดอร์ในบัญชีของคุณเพื่อให้คะแนนและเขียนรีวิว' : 'เข้าสู่ระบบเพื่อรีวิวอาหารจากออเดอร์ที่เก็บไว้ในบัญชีของคุณ' }}</p>
                @endif
                <p class="customer-closed-round__deadline"><strong>รีวิวได้ถึง</strong> @include('customer.partials.review-deadline')</p>
            @else
                <p>รีวิวได้ภายใน 24 ชั่วโมงหลังปิดรอบโต๊ะ คุณยังดูออเดอร์และรีวิวเดิมจากบัญชีของคุณได้</p>
                <p class="customer-closed-round__deadline"><strong>หมดเขต</strong> @include('customer.partials.review-deadline')</p>
            @endif

            @if ($orders->count() === 1)
                <p><strong>ออเดอร์ #{{ $orders->first()->id }}</strong></p>
                @include('ordering.closed-round-claim-form', ['order' => $orders->first(), 'primary' => true])
            @elseif ($orders->count() > 1)
                <a class="customer-button customer-button--primary" href="#closed-claim">เลือกออเดอร์เพื่อรีวิว</a>
            @elseif ($canUseCustomerAccount)
                <a class="customer-button customer-button--primary" href="{{ route('ordering.orders.review-login', $token) }}">
                    @if ($member)
                        {{ $reviewOpen ? 'ไปที่ออเดอร์ของฉันเพื่อรีวิว' : 'ดูออเดอร์ของฉัน' }}
                    @else
                        {{ $reviewOpen ? 'เข้าสู่ระบบเพื่อรีวิว' : 'เข้าสู่ระบบเพื่อดูออเดอร์' }}
                    @endif
                </a>
            @endif

            @if ($orders->isNotEmpty())
                <a class="customer-link" href="{{ route('ordering.orders.review-login', $token) }}">
                    {{ $member ? 'ดูออเดอร์ที่เก็บไว้แล้ว' : 'เข้าสู่ระบบเพื่อดูออเดอร์ที่เก็บไว้แล้ว' }}
                </a>
            @endif

        </section>

        @if ($orders->count() > 1)
            <section class="customer-panel customer-closed-round__claim" id="closed-claim" tabindex="-1" aria-labelledby="closed-claim-title">
                <h2 id="closed-claim-title">ออเดอร์จากเบราว์เซอร์นี้</h2>
                <ul class="customer-closed-round__orders">
                    @foreach ($orders as $order)
                        <li>
                            <div>
                                <strong>ออเดอร์ #{{ $order->id }}</strong>
                                <p>{{ $order->created_at->tz('Asia/Bangkok')->format('H:i') }} น.</p>
                            </div>
                            @include('ordering.closed-round-claim-form', ['primary' => false])
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @endunless
    </div>
@endsection
