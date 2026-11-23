@if ($pages->hasPages())
    <nav class="orders-pagination" aria-label="{{ $label }}">
        @if ($pages->previousPageUrl())
            <a href="{{ $pages->previousPageUrl() }}">ก่อนหน้า</a>
        @endif
        <span>{{ $pages->currentPage() }} / {{ $pages->lastPage() }}</span>
        @if ($pages->nextPageUrl())
            <a href="{{ $pages->nextPageUrl() }}">ถัดไป</a>
        @endif
    </nav>
@endif
