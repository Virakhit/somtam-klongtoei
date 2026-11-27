@use('App\Services\Payments\CheckoutQuote')

<x-back-office-workspace title="ทวนการปรับรายการ" body-class="payment-staff-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-payments.css') }}">
    </x-slot:head>

    <div class="payment-ui payment-staff">
        <header class="payment-page-heading">
            <span class="payment-icon payment-icon--hero"><x-back-office-icon name="receipt" /></span>
            <div>
                <h1>ทวนการปรับรายการ</h1>
                <p class="payment-muted">{{ isset($pickup) ? 'กลับบ้าน '.$pickup->pickupNumber() : $round->table->name.' · รอบ #'.$round->id }}</p>
            </div>
        </header>

        <section class="payment-panel payment-ticket-column payment-cancellation-review" aria-labelledby="payment-adjustment-item">
            <h2 id="payment-adjustment-item">{{ $item->menu_item_name }}</h2>
            <p>ตัดออก <strong>{{ $quantity }} จาก {{ $item->chargedQuantity() }}</strong> ที่ยังคิดเงิน · {{ $reason->label() }}</p>
            <dl class="payment-amounts">
                <div><dt>ยอดสุทธิเดิม</dt><dd>{{ CheckoutQuote::baht($quote->netSatang()) }} บาท</dd></div>
                <div><dt>มูลค่ารายการที่ตัด</dt><dd>{{ CheckoutQuote::baht($deduction) }} บาท</dd></div>
                <div><dt>ยอดก่อนส่วนลดใหม่</dt><dd>{{ CheckoutQuote::baht($adjusted->subtotalSatang) }} บาท</dd></div>
                <div><dt>ส่วนลดหลังปรับ</dt><dd>{{ CheckoutQuote::baht($adjusted->discountSatang) }} บาท</dd></div>
                <div class="payment-total"><dt>ยอดสุทธิหลังปรับ</dt><dd>{{ CheckoutQuote::baht($adjusted->netTotalSatang) }} บาท</dd></div>
            </dl>
            @if ($quote->promotionId && ! $adjusted->promotionId)
                <p class="payment-inline-note">ยอดหลังปรับไม่เข้าเงื่อนไขโปรโมชัน {{ $quote->promotionName }}</p>
            @endif
            <form method="post" action="{{ $confirmationUrl }}" class="payment-cancellation-actions">
                @csrf
                <a class="payment-action payment-action--secondary" href="{{ $returnTo }}">กลับไปแก้จำนวน</a>
                <button class="payment-action payment-action--primary" type="submit">ยืนยันปรับรายการ</button>
            </form>
        </section>
    </div>
</x-back-office-workspace>
