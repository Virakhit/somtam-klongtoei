@extends('back-office.menu.layout', ['title' => 'จัดการเมนูอาหาร'])

@php
    $canCreateMenu = auth()->user()->can('create', App\Models\MenuItem::class);
    $showCreateModal = $canCreateMenu && ! $editMenuItem && $errors->any() && old('_menu_modal') === '1';
    $statusLabels = ['all' => 'เมนูทั้งหมด', 'available' => 'เปิดขาย', 'unavailable' => 'ปิดขาย', 'archived' => 'เก็บแล้ว'];
    $status = is_string($status) && array_key_exists($status, $statusLabels) ? $status : 'all';
    $isTable = request()->query('view') === 'table';
    $viewParams = $isTable ? ['view' => 'table'] : [];
    $switchParams = request()->only(['status', 'q', 'category', 'page']);
@endphp

@section('menu-head')
    <script src="{{ asset('js/back-office-menu.js') }}" defer></script>
@endsection

@section('menu-content')
    <header class="menu-heading">
        <div>
            <h1 id="menu-page-title" tabindex="-1">จัดการเมนูอาหาร</h1>
            <p>ตรวจราคา ตัวเลือก และสถานะขายของแต่ละเมนู</p>
        </div>
        <div class="menu-actions">
            @if (isset($ingredients) && Route::has('back-office.inventory.index'))
                <a class="menu-button" href="{{ route('back-office.inventory.index') }}">คลังวัตถุดิบ</a>
            @endif
            @if ($canCreateMenu)
                <a class="menu-button menu-button--primary" href="{{ route('back-office.menu.create') }}"
                    aria-haspopup="dialog" aria-controls="menu-create-dialog" data-menu-create-open>
                    <x-back-office-icon name="plus" /> เพิ่มเมนู
                </a>
            @endif
        </div>
    </header>

    <section class="menu-list-panel" aria-label="รายการเมนูอาหาร" data-menu-list data-current-page="{{ $items->currentPage() }}"
        data-last-page="{{ $items->lastPage() }}" data-page-url="{{ $items->url(1) }}">
        <div class="menu-catalog-toolbar">
            <nav class="menu-filters" aria-label="กรองตามสถานะการขาย">
                @foreach ($statusLabels as $value => $label)
                    <a href="{{ route('back-office.menu.index', $value === 'all' ? $viewParams : $viewParams + ['status' => $value]) }}"
                        data-menu-filter-link @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if ($items->isNotEmpty())
            <div class="menu-search" role="search" aria-label="ค้นหาเมนูในสถานะที่เลือก" data-menu-search-controls hidden>
                <label for="menu-search">ค้นหาเมนู
                    <input id="menu-search" type="search" placeholder="ชื่อเมนู หมวด หรือตัวเลือก" autocomplete="off" data-menu-search>
                </label>
                <label for="menu-category-filter">หมวดอาหาร
                    <select id="menu-category-filter" data-menu-category>
                        <option value="">ทุกหมวด</option>
                    </select>
                </label>
                <button class="menu-button menu-button--quiet" type="button" data-menu-clear disabled>ล้างการค้นหา</button>
            </div>
        @endif
        <div class="menu-results-bar">
            @if ($items->isNotEmpty())
                <p class="menu-results" role="status" data-menu-results data-count="{{ number_format($items->total()) }}">{{ number_format($items->total()) }} รายการ</p>
            @endif
            <nav class="menu-view-switch" aria-label="มุมมองรายการเมนู">
                <a href="{{ route('back-office.menu.index', $switchParams) }}" data-menu-filter-link @if (! $isTable) aria-current="page" @endif>การ์ด</a>
                <a href="{{ route('back-office.menu.index', $switchParams + ['view' => 'table']) }}" data-menu-filter-link @if ($isTable) aria-current="page" @endif>ตาราง</a>
            </nav>
        </div>

        <div class="menu-list-content" data-menu-list-content @if ($items->isEmpty()) hidden @endif>
            @if ($isTable)
                <table class="menu-table" role="table" aria-label="เมนู ราคา และสถานะขาย">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">เมนูอาหาร</th>
                            <th scope="col" role="columnheader">หมวดอาหาร</th>
                            <th scope="col" class="menu-table__price" role="columnheader">ราคา (บาท)</th>
                            <th scope="col" role="columnheader">สถานะ</th>
                            <th scope="col" role="columnheader">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup" data-menu-rows>
                        @foreach ($items as $item)
                            @include('back-office.menu.list-row')
                        @endforeach
                    </tbody>
                </table>
            @else
                <ul class="menu-grid" role="list" data-menu-rows>
                    @foreach ($items as $item)
                        @include('back-office.menu.grid-card', ['priority' => $loop->first])
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($items->isEmpty())
            <div class="menu-empty">
                <x-back-office-icon name="cutlery" />
                @if ($status === 'all' && $items->total() === 0)
                    <h2>ยังไม่มีเมนูอาหาร</h2>
                    <p>{{ $canCreateMenu ? 'เพิ่มชื่อและราคาเพื่อเริ่มขายเมนูแรก' : 'รายการอาหารจะแสดงเมื่อร้านเพิ่มเมนู' }}</p>
                @else
                    <h2>ไม่มีเมนูในหน้านี้</h2>
                    <p>เลือกสถานะอื่นหรือกลับไปดูเมนูทั้งหมด</p>
                    <a class="menu-button" href="{{ route('back-office.menu.index', $viewParams) }}">ดูเมนูทั้งหมด</a>
                @endif
            </div>
        @endif

        <div class="menu-empty" data-menu-search-empty hidden>
            <h2>ไม่พบเมนูที่ค้นหา</h2>
            <p>ลองใช้ชื่อสั้นลง เปลี่ยนหมวด หรือล้างการค้นหา</p>
            <button class="menu-button" type="button" data-menu-reset>ล้างการค้นหา</button>
        </div>

        @if ($items->hasPages())
            <nav class="menu-pagination" aria-label="หน้ารายการเมนู" data-menu-pagination>
                @if ($items->previousPageUrl())
                    <a class="menu-button menu-button--quiet" href="{{ $items->previousPageUrl() }}" rel="prev">ก่อนหน้า</a>
                @endif
                <span>หน้า {{ $items->currentPage() }} จาก {{ $items->lastPage() }}</span>
                @if ($items->nextPageUrl())
                    <a class="menu-button menu-button--quiet" href="{{ $items->nextPageUrl() }}" rel="next">ถัดไป</a>
                @endif
            </nav>
        @endif
    </section>

    @if ($canCreateMenu)
        <dialog id="menu-create-dialog" class="menu-dialog menu-page" aria-labelledby="menu-create-title"
            @if ($showCreateModal) open @endif>
            <header class="menu-dialog__heading">
                <h2 id="menu-create-title">เพิ่มเมนู</h2>
                <div class="menu-actions">
                    <a class="menu-button menu-button--quiet" href="{{ route('back-office.menu.create') }}" data-menu-leave>เปิดฟอร์มเต็ม</a>
                    <a class="menu-button menu-button--quiet" href="{{ request()->fullUrl() }}" data-menu-dialog-close>ปิด</a>
                </div>
            </header>
            <div class="menu-dialog__body">
                @if ($showCreateModal)
                    @include('back-office.menu.errors', ['focusErrors' => true, 'errorFormId' => 'menu'])
                @endif
                @include('back-office.menu.item-form', [
                    'menuItem' => new App\Models\MenuItem,
                    'inModal' => true,
                    'restoreInput' => $showCreateModal,
                ])
            </div>
        </dialog>

        @if ($editMenuItem || $items->contains(fn ($item) => auth()->user()->can('update', $item)))
            <dialog id="menu-edit-dialog" class="menu-dialog menu-page" aria-labelledby="menu-edit-title"
                data-menu-edit-item="{{ $editMenuItem?->id }}" @if ($editMenuItem) open @endif>
                <header class="menu-dialog__heading">
                    <h2 id="menu-edit-title">แก้ไขเมนู</h2>
                    <div class="menu-actions">
                        <a class="menu-button menu-button--quiet" data-menu-full-edit data-menu-leave
                            @if ($editMenuItem) href="{{ route('back-office.menu.edit', $editMenuItem) }}" @else hidden @endif>เปิดฟอร์มเต็ม</a>
                        <a class="menu-button menu-button--quiet" href="{{ request()->fullUrl() }}" data-menu-dialog-close>ปิด</a>
                    </div>
                </header>
                <div class="menu-dialog__body" data-menu-edit-content>
                    @if ($editMenuItem)
                        @include('back-office.menu.edit-dialog-content', ['menuItem' => $editMenuItem, 'restoreInput' => true])
                    @endif
                </div>
                <template data-menu-edit-loading>
                    <p class="menu-dialog__message" role="status">กำลังโหลดข้อมูลเมนู…</p>
                </template>
                <template data-menu-edit-unavailable>
                    <div class="menu-dialog__message">
                        <p role="alert">โหลดฟอร์มแก้ไขไม่สำเร็จ ลองเปิดหน้าแก้ไขโดยตรง</p>
                        <a class="menu-button" data-menu-edit-fallback>เปิดหน้าแก้ไข</a>
                    </div>
                </template>
            </dialog>
        @endif
    @endif
@endsection
