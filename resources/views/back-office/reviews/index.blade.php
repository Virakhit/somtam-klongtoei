<x-back-office-workspace title="รีวิวลูกค้า">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-reviews.css') }}">
    </x-slot:head>

    <div class="reviews-page">
        <header class="workspace-heading">
            <div>
                <h1>รีวิวลูกค้า</h1>
                <p>ความคิดเห็นจากลูกค้าที่สั่งอาหารกับร้าน</p>
            </div>
        </header>

        @if (session('review_status'))
            <p class="reviews-status" role="status">{{ session('review_status') }}</p>
        @endif

        <div class="reviews-list">
            @forelse ($reviews as $review)
                @php
                    $item = $review->orderItem;
                    $error = $errors->getBag('review'.$review->id)->first('reply');
                    $draft = $error ? old('reply') : $review->reply;
                @endphp

                <article class="workspace-panel reviews-card" id="review-{{ $review->id }}" aria-labelledby="review-title-{{ $review->id }}">
                    <header class="reviews-card__head">
                        <div>
                            <h2 id="review-title-{{ $review->id }}">{{ $item->menu_item_name }}</h2>
                            <p class="reviews-meta">ออเดอร์ #{{ $item->order_id }} · รายการ #{{ $item->id }}</p>
                        </div>
                        <p class="reviews-score"><x-back-office-icon name="star" /> คะแนน {{ $review->rating }}/5</p>
                    </header>

                    <div class="reviews-snapshot" aria-label="รายละเอียดตอนสั่ง">
                        <p>
                            จำนวน {{ $item->quantity }} · ฿{{ number_format($item->unit_price_satang / 100, 2) }} ต่อหน่วย
                            · รวม ฿{{ number_format($item->line_total_satang / 100, 2) }}
                        </p>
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

                    <p class="reviews-meta">
                        {{ $review->customer->name }} ·
                        <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time>
                    </p>
                    <p class="reviews-message">{{ $review->comment ?? 'ให้คะแนนอย่างเดียว' }}</p>

                    @if ($review->reply !== null)
                        <div class="reviews-reply">
                            <p><strong>คำตอบจากร้าน</strong></p>
                            <p class="reviews-message">{{ $review->reply }}</p>
                            <p class="reviews-meta">
                                {{ $review->responder->name }} ·
                                <time datetime="{{ $review->replied_at->toIso8601String() }}">{{ $review->replied_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time>
                            </p>
                        </div>
                    @else
                        <p class="reviews-meta">ยังไม่มีคำตอบ</p>
                    @endif

                    @can('reply', $review)
                        <details @if ($error) open @endif>
                            <summary class="reviews-action">{{ $review->reply === null ? 'ตอบรีวิว' : 'แก้ไขคำตอบ' }}</summary>
                            <form class="reviews-form" method="POST" action="{{ route('back-office.reviews.reply', ['review' => $review, 'page' => $reviews->currentPage()]) }}">
                                @csrf
                                @method('PATCH')
                                <label for="reply-{{ $review->id }}">ข้อความตอบกลับสำหรับ {{ $item->menu_item_name }}</label>
                                <textarea id="reply-{{ $review->id }}" name="reply" rows="3" maxlength="2000" required
                                    @if ($error) aria-invalid="true" aria-describedby="error-{{ $review->id }}" @endif>{{ is_string($draft) ? $draft : '' }}</textarea>
                                @if ($error)
                                    <p class="reviews-error" id="error-{{ $review->id }}" role="alert">{{ $error }}</p>
                                @endif
                                <button type="submit">บันทึกคำตอบ</button>
                            </form>
                        </details>
                    @endcan
                </article>
            @empty
                <p class="workspace-panel workspace-empty reviews-empty">{{ $reviews->onFirstPage() ? 'ยังไม่มีรีวิวจากลูกค้า' : 'ไม่มีรีวิวในหน้านี้' }}</p>
            @endforelse
        </div>

        @if ($reviews->hasPages())
            <nav class="reviews-pages" aria-label="หน้ารีวิว">
                @if ($reviews->previousPageUrl())
                    <a href="{{ $reviews->previousPageUrl() }}" rel="prev">หน้าก่อนหน้า</a>
                @endif
                @if ($reviews->nextPageUrl())
                    <a href="{{ $reviews->nextPageUrl() }}" rel="next">หน้าถัดไป</a>
                @endif
            </nav>
        @endif
    </div>
</x-back-office-workspace>
