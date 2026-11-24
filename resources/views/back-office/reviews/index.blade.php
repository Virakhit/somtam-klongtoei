<x-back-office-workspace title="รีวิวลูกค้า">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-reviews.css') }}">
        <script src="{{ asset('js/back-office-reviews.js') }}" defer></script>
    </x-slot:head>

    <div class="reviews-page" data-review-page>
        <header class="workspace-heading">
            <div>
                <h1>รีวิวลูกค้า</h1>
                <p>อ่านความคิดเห็นและติดตามรีวิวที่ยังไม่มีคำตอบ</p>
            </div>
        </header>

        @if (session('review_status'))
            <p class="reviews-status" role="status" tabindex="-1" data-review-saved>{{ session('review_status') }}</p>
        @endif

        @if ($reviews->isNotEmpty())
            @php($pendingCount = $reviews->getCollection()->whereNull('reply')->count())
            <div class="reviews-toolbar" hidden data-review-filters>
                <div class="reviews-filters" role="group" aria-label="กรองรีวิวในหน้านี้">
                    <button type="button" aria-pressed="true" aria-controls="review-list" data-review-filter="all">ทั้งหมด {{ $reviews->count() }}</button>
                    <button type="button" aria-pressed="false" aria-controls="review-list" data-review-filter="pending">ยังไม่ตอบ {{ $pendingCount }}</button>
                </div>
                <p>เฉพาะรีวิวในหน้านี้</p>
                <p class="workspace-visually-hidden" role="status" data-review-filter-status></p>
            </div>

            <div class="reviews-list" id="review-list">
                @foreach ($reviews as $review)
                    @include('back-office.reviews.review', ['review' => $review, 'page' => $reviews->currentPage()])
                @endforeach
            </div>

            <p class="reviews-empty" hidden data-review-empty>ตอบครบแล้วในหน้านี้</p>
        @else
            <div class="reviews-empty">
                <h2>{{ $reviews->onFirstPage() ? 'ยังไม่มีรีวิวจากลูกค้า' : 'ไม่มีรีวิวในหน้านี้' }}</h2>
                @if ($reviews->onFirstPage())
                    <p>คะแนนและความคิดเห็นจากลูกค้าจะแสดงที่นี่เมื่อมีรีวิวใหม่</p>
                @else
                    <a href="{{ route('back-office.reviews.index') }}">กลับหน้าแรกของรีวิว</a>
                @endif
            </div>
        @endif

        @if ($reviews->hasPages())
            <nav class="reviews-pages" aria-label="หน้ารีวิว">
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
    </div>
</x-back-office-workspace>
