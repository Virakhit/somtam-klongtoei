@php
    $item = $review->orderItem;
    $pending = $review->reply === null;
    $error = $errors->getBag('review'.$review->id)->first('reply');
    $draft = $error ? old('reply') : $review->reply;
@endphp

<article class="reviews-card" id="review-{{ $review->id }}" aria-labelledby="review-title-{{ $review->id }}" data-review-state="{{ $pending ? 'pending' : 'replied' }}">
    <div class="reviews-card__main">
        <header class="reviews-card__head">
            <h2 id="review-title-{{ $review->id }}">{{ $item->menu_item_name }}</h2>
            <p class="reviews-score"><x-back-office-icon name="star" /> คะแนน {{ $review->rating }}/5</p>
        </header>
        <p class="reviews-meta">
            {{ $review->customer->name }} ·
            <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time>
        </p>
        <p class="reviews-message @if (blank($review->comment)) reviews-meta @endif">{{ filled($review->comment) ? $review->comment : 'ให้คะแนนอย่างเดียว' }}</p>

        @unless ($pending)
            <div class="reviews-reply">
                <h3>คำตอบจากร้าน</h3>
                <p class="reviews-message">{{ $review->reply }}</p>
                <p class="reviews-meta">
                    {{ $review->responder->name }} ·
                    <time datetime="{{ $review->replied_at->toIso8601String() }}">{{ $review->replied_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time>
                </p>
            </div>
        @endunless
    </div>

    <div class="reviews-card__side">
        <p class="reviews-state {{ $pending ? 'reviews-state--pending' : '' }}">{{ $pending ? 'ยังไม่มีคำตอบ' : 'ตอบแล้ว' }}</p>

        <details class="reviews-order">
            <summary aria-label="รายละเอียดออเดอร์สำหรับ {{ $item->menu_item_name }}">
                รายละเอียดออเดอร์
                <x-back-office-icon name="chevron" />
            </summary>
            <div class="reviews-snapshot">
                <p>ออเดอร์ #{{ $item->order_id }} · รายการ #{{ $item->id }}</p>
                <p>จำนวน {{ $item->quantity }} · ฿{{ number_format($item->unit_price_satang / 100, 2) }} ต่อหน่วย</p>
                <p><strong>รวม ฿{{ number_format($item->line_total_satang / 100, 2) }}</strong></p>
                @if ($item->options_snapshot)
                    <ul aria-label="ตัวเลือกตอนสั่ง">
                        @foreach ($item->options_snapshot as $option)
                            <li>
                                {{ $option['name'] }}
                                @if ($option['price_delta_satang'] > 0)
                                    <span>+฿{{ number_format($option['price_delta_satang'] / 100, 2) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </details>
    </div>

    @can('reply', $review)
        <details class="reviews-editor" @if ($error) open @endif>
            <summary class="reviews-action {{ $pending ? 'reviews-action--primary' : '' }}" aria-label="{{ $pending ? 'ตอบรีวิว' : 'แก้ไขคำตอบ' }}สำหรับ {{ $item->menu_item_name }}">
                {{ $pending ? 'ตอบรีวิว' : 'แก้ไขคำตอบ' }}
            </summary>
            <form class="reviews-form" method="POST" action="{{ route('back-office.reviews.reply', ['review' => $review, 'page' => $page]) }}" data-review-form>
                @csrf
                @method('PATCH')
                <label for="reply-{{ $review->id }}">ข้อความตอบกลับสำหรับ {{ $item->menu_item_name }}</label>
                <p class="reviews-meta" id="reply-hint-{{ $review->id }}">คำตอบจะแสดงบนหน้ารีวิวอาหาร สูงสุด 2,000 ตัวอักษร</p>
                <textarea id="reply-{{ $review->id }}" name="reply" rows="3" maxlength="2000" required
                    aria-describedby="reply-hint-{{ $review->id }}{{ $error ? ' error-'.$review->id : '' }}"
                    @if ($error) aria-invalid="true" data-review-invalid @endif>{{ is_string($draft) ? $draft : '' }}</textarea>
                @if ($error)
                    <p class="reviews-error" id="error-{{ $review->id }}" role="alert">{{ $error }}</p>
                @endif
                <div class="reviews-form__actions">
                    <button type="submit" class="reviews-action reviews-action--primary">บันทึกคำตอบ</button>
                    <button type="button" class="reviews-action" hidden data-review-close>ปิดช่องตอบ</button>
                    <span class="reviews-pending" role="status" data-review-pending></span>
                </div>
            </form>
        </details>
    @endcan
</article>
