@if ($records->hasPages())
    <nav class="inventory-pagination" aria-label="เปลี่ยนหน้า">
        @if ($records->onFirstPage())
            <span class="inventory-pagination-spacer" aria-hidden="true"></span>
        @else
            <a class="inventory-button" rel="prev" href="{{ $records->previousPageUrl() }}">ก่อนหน้า</a>
        @endif
        <span>หน้า {{ $records->currentPage() }} จาก {{ $records->lastPage() }}</span>
        @if ($records->hasMorePages())
            <a class="inventory-button" rel="next" href="{{ $records->nextPageUrl() }}">ถัดไป</a>
        @else
            <span class="inventory-pagination-spacer" aria-hidden="true"></span>
        @endif
    </nav>
@endif
