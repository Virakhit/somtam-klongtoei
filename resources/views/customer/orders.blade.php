@extends('customer.layout', ['title' => 'ออเดอร์ของฉัน'])

@section('content')
    @php
        $failedItemId = $errors->any() ? filter_var(old('_review_item'), FILTER_VALIDATE_INT) : false;
        $failedItemVisible = $failedItemId && $orders->getCollection()->contains(
            fn ($order) => $order->tableSession->closed_at !== null
                && $order->items->contains(fn ($item) => $item->id === $failedItemId && ! $item->review)
        );
    @endphp

    @include('customer.partials.heading', [
        'icon' => 'receipt',
        'heading' => 'ออเดอร์ของฉัน',
        'description' => 'ดูสถานะออเดอร์ที่ผูกกับบัญชี และรีวิวอาหารหลังปิดรอบโต๊ะ',
    ])

    @include('customer.partials.feedback', [
        'errorTitle' => 'ส่งรีวิวไม่สำเร็จ',
        'errorFields' => $failedItemVisible ? ['rating' => 'rating-'.$failedItemId, 'comment' => 'comment-'.$failedItemId] : [],
    ])

    <div class="customer-order-list">
        @forelse ($orders as $order)
            @php($roundIsClosed = $order->tableSession->closed_at !== null)
            <article class="customer-panel customer-order" aria-labelledby="order-title-{{ $order->id }}">
                @include('customer.partials.order-heading', ['roundIsClosed' => $roundIsClosed])

                @if ($roundIsClosed)
                    <p class="customer-order__review-info customer-order__review-info--closed"><x-back-office-icon name="table" /> ปิดรอบโต๊ะแล้ว</p>
                @else
                    <p class="customer-order__review-info"><x-back-office-icon name="info" /> เขียนรีวิวได้หลังปิดรอบโต๊ะ</p>
                @endif

                <ul class="customer-order__items">
                    @foreach ($order->items as $item)
                        <li>
                            @include('customer.partials.order-item', ['withReview' => true])
                            @if ($item->review)
                                <div class="customer-review-result">
                                    <strong><x-back-office-icon name="star" /> คะแนนของคุณ {{ $item->review->rating }}/5</strong>
                                    @if ($item->review->comment)
                                        <p>{{ $item->review->comment }}</p>
                                    @endif
                                </div>
                            @elseif ($roundIsClosed)
                                @include('customer.partials.review-form')
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="customer-order-total"><span>ยอดออเดอร์</span><strong class="customer-amount">฿{{ number_format($order->total_satang / 100, 2) }}</strong></p>
            </article>
        @empty
            <section class="customer-panel customer-empty" aria-labelledby="customer-empty-title">
                <x-back-office-icon name="receipt" />
                <h2 id="customer-empty-title">ยังไม่มีออเดอร์ที่ผูกกับบัญชีนี้</h2>
                <p>เปิดประวัติออเดอร์จากเมนู QR ของโต๊ะ แล้วเลือก <strong>ผูกออเดอร์นี้กับบัญชี</strong> ก่อนปิดรอบโต๊ะ</p>
            </section>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <nav class="customer-pagination" aria-label="หน้าประวัติออเดอร์">
            @if ($orders->previousPageUrl())
                <a class="customer-button customer-button--secondary" rel="prev" href="{{ $orders->previousPageUrl() }}">ก่อนหน้า</a>
            @endif
            <span>หน้า {{ $orders->currentPage() }} จาก {{ $orders->lastPage() }}</span>
            @if ($orders->nextPageUrl())
                <a class="customer-button customer-button--secondary" rel="next" href="{{ $orders->nextPageUrl() }}">ถัดไป</a>
            @endif
        </nav>
    @endif
@endsection
