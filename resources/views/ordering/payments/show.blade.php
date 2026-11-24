@use('App\Services\Payments\CheckoutQuote')

@php
    $hasOrders = $quote->orderCount > 0;
    $hasBalance = $quote->netSatang() > 0;
    $menuUrl = route('ordering.tables.resolve', $token);
@endphp

<x-back-office-layout title="ชำระเงิน" body-class="payment-customer-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-payments.css') }}">
        <script src="{{ asset('js/back-office-payments.js') }}" defer></script>
    </x-slot:head>

    <div class="payment-ui payment-customer">
        <header class="payment-customer-nav">
            <div class="payment-customer-wrap payment-customer-nav-inner">
                <div class="payment-customer-brand">
                    <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" width="36" height="36" alt="">
                    <span>{{ $shopProfile->displayName() }}</span>
                </div>
                <span class="payment-customer-table" data-live-payment>
                    <x-back-office-icon name="table" /> {{ $tableName }}
                </span>
            </div>
        </header>

        <main class="payment-customer-wrap payment-customer-main">
            <div data-live-payment>
                <header class="payment-customer-heading">
                    <h1>ชำระเงิน</h1>
                    @if ($hasOrders && $hasBalance)
                        <span class="payment-state payment-state--waiting">ยังไม่ยืนยันการชำระ</span>
                    @elseif ($hasOrders)
                        <span class="payment-state payment-state--paid">ไม่มีเงินที่ต้องชำระ</span>
                    @endif
                </header>

                <div class="payment-customer-columns">
                    <section class="payment-panel payment-customer-tender" aria-labelledby="customer-payment-heading">
                        @if (! $hasOrders)
                            <h2 id="customer-payment-heading">รอบนี้ยังไม่มีออเดอร์ที่คิดเงินได้</h2>
                            <p class="payment-muted">สั่งอาหารจากเมนูของโต๊ะนี้ แล้วกลับมาดูยอดอีกครั้ง</p>
                            <a class="payment-action payment-action--primary" href="{{ $menuUrl }}">ไปหน้าสั่งอาหาร</a>
                        @elseif (! $hasBalance)
                            <h2 id="customer-payment-heading">ยอดสุทธิ 0.00 บาท</h2>
                            <p class="payment-muted">แจ้งพนักงานให้ตรวจยอดและปิดรอบโต๊ะได้เลย</p>
                        @else
                            <h2 id="customer-payment-heading" @class(['payment-customer-visually-hidden' => $qrUrl])>{{ $qrUrl ? 'สแกน QR เพื่อโอน' : 'วิธีชำระเงิน' }}</h2>
                            <dl class="payment-customer-due">
                                <dt>ยอดสุทธิ</dt>
                                <dd>{{ CheckoutQuote::baht($quote->netSatang()) }} บาท</dd>
                            </dl>
                            <x-payment-qr :quote="$quote" :qr-url="$qrUrl" :download="true" />
                            @if ($qrUrl)
                                <p class="payment-inline-note">โอนแล้วให้แจ้งพนักงานตรวจยอดก่อนโอนซ้ำ</p>
                            @endif
                            <div class="payment-cash-option">
                                <x-back-office-icon name="cash" />
                                <div>
                                    <h3>ชำระเงินสด</h3>
                                    <p class="payment-muted">แจ้งพนักงานที่โต๊ะเพื่อรับชำระเงิน</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    @if ($hasOrders)
                        <section class="payment-panel payment-customer-bill" aria-labelledby="customer-bill-heading">
                            <h2 id="customer-bill-heading">รายการอาหาร</h2>
                            <ul class="payment-customer-items" role="list">
                                @foreach ($quote->orders as $order)
                                    @foreach ($order->items as $item)
                                        <li>
                                            <div class="payment-customer-item-name">
                                                <strong>{{ $item->menu_item_name }}</strong>
                                                <span class="payment-customer-quantity" aria-label="จำนวน {{ $item->quantity }}">×{{ $item->quantity }}</span>
                                                @if ($item->options_snapshot)
                                                    <p class="payment-muted">{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</p>
                                                @endif
                                            </div>
                                            <span class="payment-number">{{ CheckoutQuote::baht($item->line_total_satang) }} บาท</span>
                                        </li>
                                    @endforeach
                                @endforeach
                            </ul>
                            <dl class="payment-amounts">
                                <div><dt>ยอดก่อนส่วนลด</dt><dd>{{ CheckoutQuote::baht($quote->subtotalSatang) }} บาท</dd></div>
                                <div>
                                    <dt>ส่วนลด @if ($quote->promotionName)<span class="payment-promo">{{ $quote->promotionName }}</span>@endif</dt>
                                    <dd>{{ $quote->discountSatang > 0 ? '−' : '' }}{{ CheckoutQuote::baht($quote->discountSatang) }} บาท</dd>
                                </div>
                                <div class="payment-total"><dt>ยอดสุทธิ</dt><dd>{{ CheckoutQuote::baht($quote->netSatang()) }} บาท</dd></div>
                            </dl>

                            @if ($promotions->isNotEmpty())
                                <form class="payment-promotion-form" method="post" action="{{ route('ordering.payments.promotion', $token) }}" data-promotion-submit>
                                    @csrf
                                    <label for="promotion-id">โปรโมชันของรอบนี้</label>
                                    <div class="payment-promotion-controls">
                                        <select id="promotion-id" name="promotion_id" @error('promotion_id') aria-invalid="true" aria-describedby="promotion-error" data-payment-focus @enderror>
                                            <option value="">ไม่ใช้โปรโมชัน</option>
                                            @foreach ($promotions as $promotion)
                                                <option value="{{ $promotion->getKey() }}" @selected($quote->promotionId === $promotion->getKey())>{{ $promotion->name }}</option>
                                            @endforeach
                                        </select>
                                        <button class="payment-action payment-action--secondary" type="submit">อัปเดตโปรโมชัน</button>
                                    </div>
                                    @error('promotion_id')
                                        <p id="promotion-error" class="payment-error" role="alert">{{ $message }}</p>
                                    @enderror
                                    <p class="payment-muted" role="status" data-promotion-pending hidden>กำลังอัปเดตยอด…</p>
                                </form>
                            @elseif ($errors->has('promotion_id'))
                                <p class="payment-error" role="alert" tabindex="-1" data-payment-focus>{{ $errors->first('promotion_id') }}</p>
                            @endif
                        </section>
                    @endif
                </div>

                @if ($hasOrders)
                    <footer class="payment-customer-status">
                        <p class="payment-muted">หลังพนักงานยืนยันและปิดรอบโต๊ะ หากเปิดลิงก์นี้ไม่ได้ ให้สอบถามพนักงาน</p>
                        <div class="payment-customer-actions">
                            <a class="payment-action payment-action--primary" href="{{ $menuUrl }}">กลับหน้าสั่งอาหาร</a>
                            <a class="payment-action payment-action--secondary" href="{{ route('ordering.payments.show', $token) }}" data-refresh-payment>
                                <x-back-office-icon name="refresh" /> ตรวจสถานะรอบ
                            </a>
                        </div>
                        <p class="payment-muted payment-refresh-feedback" role="status" data-refresh-feedback></p>
                    </footer>
                @endif
            </div>

            <section class="payment-panel payment-customer-tender payment-unavailable" aria-labelledby="payment-unavailable-heading" data-payment-unavailable hidden>
                <h1 id="payment-unavailable-heading" tabindex="-1">ลิงก์ชำระเงินใช้ไม่ได้แล้ว</h1>
                <p>หากจ่ายแล้ว ให้พนักงานตรวจสอบยอดก่อนจ่ายซ้ำ หากยังไม่ได้จ่าย ให้พนักงานช่วยตรวจรอบโต๊ะ</p>
            </section>
        </main>
    </div>
</x-back-office-layout>
