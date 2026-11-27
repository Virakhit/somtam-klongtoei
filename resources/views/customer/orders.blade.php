@extends('customer.layout', ['title' => 'ออเดอร์ของฉัน'])

@section('content')
    @php
        $failedItemId = $errors->any() ? filter_var(old('_review_item'), FILTER_VALIDATE_INT) : false;
        $failedItemVisible = $failedItemId && $orders->getCollection()->contains(
            fn ($order) => $order->status !== \App\Enums\OrderStatus::Cancelled
                && $order->tableSession->isWithinClosedRoundWindow()
                && $order->items->contains(fn ($item) => $item->id === $failedItemId
                    && ! $item->review
                    && $item->chargedQuantity() > 0)
        );
    @endphp

    @include('customer.partials.heading', [
        'icon' => 'receipt',
        'heading' => 'ออเดอร์ของฉัน',
        'description' => 'ดูออเดอร์ที่เก็บไว้ในบัญชี และรีวิวอาหารภายใน 24 ชั่วโมงหลังปิดรอบโต๊ะ',
    ])

    @if ($roundFilter)
        <div class="customer-order-filter">
            <p>ออเดอร์ของรอบโต๊ะที่เลือก</p>
            <a class="customer-link" href="{{ route('customer.orders.index') }}">ดูออเดอร์ทั้งหมด</a>
        </div>
    @endif
    @if (session('review_notice'))
        <p class="customer-feedback" role="status" tabindex="-1" data-customer-success>{{ session('review_notice') }}</p>
    @endif

    @include('customer.partials.feedback', [
        'errorTitle' => 'ส่งรีวิวไม่สำเร็จ',
        'errorFields' => $failedItemVisible ? ['rating' => 'rating-'.$failedItemId, 'comment' => 'comment-'.$failedItemId] : [],
    ])

    <div class="customer-order-list">
        @forelse ($orders as $order)
            @php
                $roundIsClosed = $order->tableSession->closed_at !== null;
                $reviewOpen = $order->tableSession->isWithinClosedRoundWindow();
                $orderCancelled = $order->status === \App\Enums\OrderStatus::Cancelled;
            @endphp
            <article class="customer-panel customer-order" aria-labelledby="order-title-{{ $order->id }}">
                @include('customer.partials.order-heading', ['roundIsClosed' => $roundIsClosed, 'showTotal' => true])

                @if ($orderCancelled)
                    <p class="customer-order__review-info customer-order__review-info--closed"><x-back-office-icon name="info" /> ออเดอร์นี้ถูกยกเลิก จึงรีวิวไม่ได้</p>
                @elseif ($reviewOpen)
                    <p class="customer-order__review-info"><x-back-office-icon name="star" /> <span>รีวิวได้ถึง @include('customer.partials.review-deadline', ['deadline' => $order->tableSession->closedRoundDeadline()])</span></p>
                @elseif ($roundIsClosed)
                    <p class="customer-order__review-info customer-order__review-info--closed"><x-back-office-icon name="info" /> หมดเวลารีวิวแล้ว</p>
                @else
                    <p class="customer-order__review-info"><x-back-office-icon name="info" /> เขียนรีวิวได้หลังปิดรอบโต๊ะ</p>
                @endif

                <ul class="customer-order__items">
                    @foreach ($order->items as $item)
                        <li>
                            @include('customer.partials.order-item', ['withReview' => true])
                            @if ($item->review)
                                <div class="customer-review-result">
                                    <strong>@include('customer.partials.stars', ['rating' => $item->review->rating]) คะแนนของคุณ {{ $item->review->rating }}/5</strong>
                                    @if ($item->review->comment)
                                        <p>{{ $item->review->comment }}</p>
                                    @endif
                                </div>
                            @elseif ($orderCancelled)
                                {{-- The order-level notice explains why no review form is shown. --}}
                            @elseif ($item->chargedQuantity() < 1)
                                <p class="customer-order__review-info customer-order__review-info--closed">
                                    <x-back-office-icon name="info" /> รายการนี้ถูกตัดออกจากบิล จึงรีวิวไม่ได้
                                </p>
                            @elseif ($reviewOpen)
                                @include('customer.partials.review-form')
                            @endif
                        </li>
                    @endforeach
                </ul>
            </article>
        @empty
            <section class="customer-panel customer-empty" aria-labelledby="customer-empty-title">
                <x-back-office-icon name="receipt" />
                <h2 id="customer-empty-title">{{ $roundFilter ? 'ยังไม่มีออเดอร์ของรอบนี้ในบัญชี' : 'ยังไม่มีออเดอร์ที่ผูกกับบัญชีนี้' }}</h2>
                <p>เปิดลิงก์ QR จากเบราว์เซอร์ที่ใช้สั่งอาหารเพื่อเก็บออเดอร์ ภายใน 24 ชั่วโมงหลังปิดรอบโต๊ะ</p>
            </section>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <nav class="customer-pagination" aria-label="หน้าประวัติออเดอร์">
            @if ($orders->previousPageUrl())
                <a class="customer-button customer-button--secondary" rel="prev" href="{{ $orders->previousPageUrl() }}">ก่อนหน้า</a>
            @endif
            <span aria-current="page">หน้า {{ $orders->currentPage() }} จาก {{ $orders->lastPage() }}</span>
            @if ($orders->nextPageUrl())
                <a class="customer-button customer-button--secondary" rel="next" href="{{ $orders->nextPageUrl() }}">ถัดไป</a>
            @endif
        </nav>
    @endif

    @if ($failedItemVisible && $errors->has('rating'))
        <script type="module">
            const rating = document.querySelector('[data-customer-rating-error]');
            rating?.addEventListener('change', () => {
                const options = rating.querySelectorAll('input[type="radio"]');
                options.forEach((option) => {
                    option.removeAttribute('aria-invalid');
                    option.removeAttribute('aria-describedby');
                });
                rating.querySelector('.customer-field__error').hidden = true;

                const feedback = document.querySelector('[data-customer-error]');
                feedback?.querySelector('a[href="#' + options[0].id + '"]')?.closest('li')?.remove();
                if (feedback && !feedback.querySelector('li')) feedback.hidden = true;
            }, { once: true });
        </script>
    @endif
@endsection
