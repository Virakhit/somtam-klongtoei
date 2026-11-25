@use('App\Enums\PromotionDiscountType')
@use('App\Services\Payments\CheckoutQuote')

<div data-history-promotion>
    @if ($availablePromotions->isNotEmpty() || $errors->has('promotion_id'))
        <section class="so-history-promotion" aria-labelledby="so-round-promotion">
            <header>
                <h2 id="so-round-promotion">โปรโมชันของรอบโต๊ะ</h2>
                @if ($selectedPromotionId)
                    <p class="so-promotion-selected">ใช้ {{ $selectedPromotionName }} · ส่วนลด {{ CheckoutQuote::baht($promotionDiscountSatang) }} บาท</p>
                @endif
            </header>
            @if ($availablePromotions->isNotEmpty())
                <form action="{{ route('ordering.orders.promotion', $token, absolute: false) }}" method="post">
                    @csrf
                    <label for="promotion-id">เลือกโปรโมชัน</label>
                    <div class="so-history-promotion-controls">
                        <select id="promotion-id" name="promotion_id" @error('promotion_id') aria-invalid="true" aria-describedby="promotion-error" @enderror>
                            <option value="">ไม่ใช้โปรโมชัน</option>
                            @foreach ($availablePromotions as $promotion)
                                <option value="{{ $promotion->id }}" @selected($selectedPromotionId === $promotion->id)>{{ $promotion->name }}</option>
                            @endforeach
                        </select>
                        <button class="so-secondary" type="submit">อัปเดตโปรโมชัน</button>
                    </div>
                </form>
                <details class="so-history-promotion-terms">
                    <summary>เงื่อนไขโปรโมชัน</summary>
                    <ul role="list">
                        @foreach ($availablePromotions as $promotion)
                            <li>
                                <strong>{{ $promotion->name }}</strong>
                                <small>
                                    ลด {{ $promotion->discount_type === PromotionDiscountType::Percent
                                        ? number_format($promotion->discount_value / 100, 2).'%'
                                        : CheckoutQuote::baht($promotion->discount_value).' บาท' }}
                                    @if ($promotion->minimum_subtotal_satang > 0)
                                        · ยอดสั่งขั้นต่ำ {{ CheckoutQuote::baht($promotion->minimum_subtotal_satang) }} บาท
                                    @endif
                                </small>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
            @error('promotion_id')
                <p id="promotion-error" class="so-error" role="alert">{{ $message }}</p>
            @enderror
        </section>
    @endif
</div>
