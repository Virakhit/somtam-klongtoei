<x-back-office-layout title="ชำระเงิน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-payments.css') }}">
    </x-slot:head>

    <main class="payments-page payments-page--customer">
        <a class="payments-link" href="{{ route('ordering.tables.resolve', $token) }}">กลับหน้าสั่งอาหาร</a>
        <section class="payments-card" aria-labelledby="customer-checkout-heading">
            <h1 id="customer-checkout-heading">ชำระเงิน · {{ $tableName }}</h1>
            <dl class="payments-totals">
                <div><dt>ยอดก่อนส่วนลด</dt><dd>{{ $quote::baht($quote->subtotalSatang) }} บาท</dd></div>
                <div><dt>{{ $quote->promotionName ? 'ส่วนลด · '.$quote->promotionName : 'ส่วนลด' }}</dt><dd>{{ $quote::baht($quote->discountSatang) }} บาท</dd></div>
                <div class="payments-totals__net"><dt>ยอดสุทธิ</dt><dd>{{ $quote::baht($quote->netSatang()) }} บาท</dd></div>
            </dl>

            @if ($promotions->isNotEmpty())
                <form class="payments-confirm" method="post" action="{{ route('ordering.payments.promotion', $token) }}">
                    @csrf
                    <label for="promotion-id">โปรโมชันของรอบนี้</label>
                    <select id="promotion-id" name="promotion_id" @error('promotion_id') aria-invalid="true" aria-describedby="promotion-error" @enderror>
                        <option value="">ไม่ใช้โปรโมชัน</option>
                        @foreach ($promotions as $promotion)
                            <option value="{{ $promotion->getKey() }}" @selected($quote->promotionId === $promotion->getKey())>{{ $promotion->name }}</option>
                        @endforeach
                    </select>
                    @error('promotion_id')
                        <p id="promotion-error" class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                    <button class="payments-button" type="submit">อัปเดตโปรโมชัน</button>
                </form>
            @elseif ($errors->has('promotion_id'))
                <p class="field-error" role="alert">{{ $errors->first('promotion_id') }}</p>
            @endif
        </section>

        <section class="payments-card payments-qr-panel" aria-labelledby="customer-qr-heading">
            <h2 id="customer-qr-heading">QR ชำระเงิน</h2>
            <p>{{ $shopProfile->displayName() }}</p>
            <x-payment-qr :quote="$quote" :qr-url="$qrUrl" />
            @if ($quote->orderCount > 0 && $quote->netSatang() > 0 && $qrUrl)
                <p class="payments-transfer-note">โอนแล้วแจ้งพนักงานเพื่อตรวจสอบและปิดรอบโต๊ะ</p>
            @endif
        </section>
    </main>
</x-back-office-layout>
