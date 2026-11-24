<x-back-office-layout title="รีวิวอาหาร" body-class="customer-reviews">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/customer-reviews.css') }}">
    </x-slot:head>

    <header class="customer-reviews__brand">
        <div class="customer-reviews__brand-inner">
            <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="42" height="42">
            <span>{{ ($shopProfile ?? null)?->displayName() ?? config('app.name') }}</span>
        </div>
    </header>

    <main class="customer-reviews__layout" id="reviews-start" tabindex="-1">
        <header class="customer-reviews__intro">
            <div class="customer-reviews__intro-copy">
                <h1>รีวิวอาหาร</h1>
                <p>คะแนนและความคิดเห็นจากลูกค้าที่สั่งอาหารกับร้าน</p>
                @if ($reviews->isNotEmpty())
                    <a class="customer-reviews__read" href="#review-feed">{{ $reviews->onFirstPage() ? 'อ่านรีวิวล่าสุด' : 'อ่านรีวิวหน้านี้' }}</a>
                @endif
            </div>
            <div class="customer-reviews__photo">
                <img src="{{ asset('images/som-tam-thai.webp') }}" alt="ส้มตำไทยกับมะนาวและถั่วลิสง" width="768" height="512">
            </div>
        </header>

        <div class="customer-reviews__content" id="review-feed" tabindex="-1">
            @if ($reviews->isNotEmpty())
                <header class="customer-reviews__feed-header">
                    <h2>{{ $reviews->onFirstPage() ? 'รีวิวล่าสุด' : 'รีวิวอาหาร · หน้า '.$reviews->currentPage() }}</h2>
                    <p class="customer-reviews__return">เมื่อเปิดจากเมนู QR กลับไปสั่งอาหารต่อในแท็บเดิมได้</p>
                </header>
                <div class="customer-reviews__list">
                    @foreach ($reviews as $review)
                        <article class="customer-reviews__entry">
                            <header>
                                <h3>{{ $review->menu_item_name }}</h3>
                                <p class="customer-reviews__score">@include('customer.partials.stars', ['rating' => $review->rating]) คะแนน {{ $review->rating }}/5</p>
                            </header>
                            @if (filled($review->comment))
                                <p class="customer-reviews__message">{{ $review->comment }}</p>
                            @else
                                <p class="customer-reviews__quiet">ให้คะแนนอย่างเดียว</p>
                            @endif
                            @if (filled($review->reply))
                                <div class="customer-reviews__reply">
                                    <h4>คำตอบจากร้าน</h4>
                                    <p class="customer-reviews__message">{{ $review->reply }}</p>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <div class="customer-reviews__empty">
                    <h2>{{ $reviews->onFirstPage() ? 'ยังไม่มีรีวิวอาหาร' : 'ไม่มีรีวิวในหน้านี้' }}</h2>
                    @if ($reviews->onFirstPage())
                        <p>เมื่อมีลูกค้าให้คะแนนหรือแสดงความคิดเห็น รีวิวจะแสดงที่นี่</p>
                        <p class="customer-reviews__return">เมื่อเปิดจากเมนู QR กลับไปสั่งอาหารต่อในแท็บเดิมได้</p>
                    @else
                        <a href="{{ route('ordering.reviews.index') }}">กลับหน้าแรกของรีวิว</a>
                    @endif
                </div>
            @endif

            @if ($reviews->hasPages())
                <nav class="customer-reviews__pagination" aria-label="หน้ารีวิวอาหาร">
                    <div>
                        @if ($reviews->previousPageUrl())
                            <a href="{{ $reviews->previousPageUrl() }}" rel="prev">หน้าก่อนหน้า</a>
                        @endif
                    </div>
                    <span aria-current="page">หน้า {{ $reviews->currentPage() }}</span>
                    <div>
                        @if ($reviews->nextPageUrl())
                            <a href="{{ $reviews->nextPageUrl() }}" rel="next">หน้าถัดไป</a>
                        @endif
                    </div>
                </nav>
            @endif

            @if ($reviews->count() > 3)
                <a class="customer-reviews__top" href="#reviews-start">กลับด้านบน</a>
            @endif
        </div>
    </main>
</x-back-office-layout>
