@if ($records->hasPages())
    <nav class="inventory-pagination" aria-label="เปลี่ยนหน้า">
        @unless ($records->onFirstPage())
            <a class="inventory-button" rel="prev" href="{{ $records->previousPageUrl() }}">ก่อนหน้า</a>
        @endunless
        <span>หน้า {{ $records->currentPage() }} จาก {{ $records->lastPage() }}</span>
        @if ($records->hasMorePages())
            <a class="inventory-button" rel="next" href="{{ $records->nextPageUrl() }}">ถัดไป</a>
        @endif
    </nav>
@endif
