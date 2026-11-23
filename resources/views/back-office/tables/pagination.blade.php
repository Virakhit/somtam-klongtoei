@if ($records->hasPages())
    <nav class="table-module-pagination" aria-label="เปลี่ยนหน้า">
        @if (! $records->onFirstPage())
            <a class="table-module-link" rel="prev" href="{{ $records->previousPageUrl() }}">ก่อนหน้า</a>
        @endif
        <span>หน้า {{ $records->currentPage() }} จาก {{ $records->lastPage() }}</span>
        @if ($records->hasMorePages())
            <a class="table-module-link" rel="next" href="{{ $records->nextPageUrl() }}">ถัดไป</a>
        @endif
    </nav>
@endif
