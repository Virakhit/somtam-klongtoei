@if ($records->hasPages() && $records->count() > 0)
    <nav class="table-ops__pages" aria-label="เปลี่ยนหน้า">
        <span aria-current="page">หน้า {{ $records->currentPage() }} / {{ $records->lastPage() }}</span>
        <div>
            @if ($previousPage = $records->previousPageUrl())
                <a class="table-action" rel="prev" href="{{ $previousPage }}">ก่อนหน้า</a>
            @endif
            @if ($nextPage = $records->nextPageUrl())
                <a class="table-action" rel="next" href="{{ $nextPage }}">ถัดไป</a>
            @endif
        </div>
    </nav>
@endif
