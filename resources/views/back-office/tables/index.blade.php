@php
    $listUrl = route('back-office.tables.index', $listQuery);
    $searchQuery = $search === '' ? [] : ['q' => $search];
    $statusQuery = $status === '' ? [] : ['status' => $status];
    $availableCount = $tables->getCollection()->filter(fn ($table) => $table->activeSession === null)->count();
@endphp

<x-back-office-workspace title="จัดการโต๊ะ">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
        <script src="{{ asset('js/back-office-tables.js') }}" defer></script>
        @if ($qrSession)
            <script src="{{ asset('js/table-qr-vendor/qrcode-generator-2.0.4.js') }}" defer></script>
            <script src="{{ asset('js/back-office-table-qr.js') }}" defer></script>
        @endif
    </x-slot:head>

    @if ($qrSession)
        <x-slot:dialog>
            @include('back-office.tables.qr-dialog', ['tableSession' => $qrSession])
        </x-slot:dialog>
    @endif

    <div class="table-ops">
        <header class="table-ops__heading">
            <h1>จัดการโต๊ะ</h1>
            <div class="table-ops__tools">
                <a class="table-action" href="{{ $listUrl }}">รีเฟรช</a>
                @if ($canAddTables)
                    <a class="table-action table-action--primary" href="{{ route('back-office.tables.index', $listQuery + ['add' => '1']) }}"
                        aria-haspopup="dialog" data-add-table-open><x-back-office-icon name="plus" /> เพิ่มโต๊ะ</a>
                @endif
            </div>
        </header>

        @if (session('status'))
            <p class="table-ops__notice" role="status">{{ session('status') }}</p>
        @endif

        <section class="table-ops__controls" aria-label="ค้นหาและกรองโต๊ะ">
            <nav class="table-ops__filters" aria-label="สถานะโต๊ะ">
                @foreach (['' => 'ทุกโต๊ะ', 'available' => 'ว่าง', 'open' => 'เปิดรอบอยู่'] as $key => $label)
                    <a class="table-action" href="{{ route('back-office.tables.index', $searchQuery + ($key === '' ? [] : ['status' => $key])) }}"
                        @if ($status === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form class="table-ops__search" role="search" method="get" action="{{ route('back-office.tables.index') }}">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <label class="workspace-visually-hidden" for="table-search">ค้นหาชื่อโต๊ะ</label>
                <input id="table-search" name="q" type="search" value="{{ $search }}" maxlength="80" placeholder="ค้นหาชื่อโต๊ะ">
                <button type="submit" class="table-action">ค้นหา</button>
                @if ($search !== '')
                    <a class="table-action table-action--plain" href="{{ route('back-office.tables.index', $statusQuery) }}">ล้างคำค้น</a>
                @endif
            </form>
        </section>

        @if ($tables->isEmpty())
            <div class="table-ops__empty">
                @if ($tables->total() > 0)
                    <h2>ไม่มีโต๊ะในหน้านี้</h2>
                    <a class="table-action" href="{{ $tables->url(1) }}">ไปหน้าแรกของรายการ</a>
                @elseif ($search !== '' || $status !== '')
                    <h2>ไม่พบโต๊ะที่ตรงกับตัวกรอง</h2>
                    <a class="table-action" href="{{ route('back-office.tables.index') }}">ดูทุกโต๊ะ</a>
                @else
                    <h2>ยังไม่มีโต๊ะในระบบ</h2>
                    <p>{{ $canAddTables ? 'กดเพิ่มโต๊ะเพื่อเริ่มเปิดรอบรับลูกค้า' : 'ให้ผู้ดูแลร้านสร้างรายการโต๊ะก่อนเปิดรอบ' }}</p>
                @endif
            </div>
        @else
            <section class="table-ops__board" aria-labelledby="table-board-heading">
                <header class="table-ops__board-heading">
                    <h2 id="table-board-heading">รายการโต๊ะ</h2>
                    <ul class="table-ops__legend" role="list" aria-label="จำนวนโต๊ะในหน้านี้">
                        <li class="table-ops__summary-label">หน้านี้</li>
                        <li class="table-ops__status table-ops__status--available">ว่าง <strong>{{ $availableCount }}</strong></li>
                        <li class="table-ops__status table-ops__status--open">เปิดรอบอยู่ <strong>{{ $tables->count() - $availableCount }}</strong></li>
                    </ul>
                </header>
                <ul class="table-ops__grid" role="list">
                    @foreach ($tables as $table)
                        @php($activeSession = $table->activeSession)
                        <li @class(['table-ops__card', 'table-ops__card--open' => $activeSession !== null])>
                            <div class="table-ops__card-header">
                                <span class="table-ops__symbol"><x-back-office-icon name="table" /></span>
                                <span @class(['table-ops__status', 'table-ops__status--open' => $activeSession !== null, 'table-ops__status--available' => $activeSession === null])>
                                    {{ $activeSession ? 'เปิดรอบอยู่' : 'ว่าง' }}
                                </span>
                            </div>
                            <h3>{{ $table->name }}</h3>
                            @if ($activeSession)
                                <p class="table-ops__round">
                                    <span>รอบ #{{ $activeSession->id }}</span>
                                    <time datetime="{{ $activeSession->opened_at->toIso8601String() }}">{{ $activeSession->opened_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }} น.</time>
                                </p>
                            @endif
                            <div class="table-ops__card-actions">
                                @if ($activeSession)
                                    <a class="table-action" href="{{ route('back-office.tables.sessions.qr', ['tableSession' => $activeSession, ...$listQuery]) }}"
                                        aria-label="แสดง QR สำหรับ {{ $table->name }}"><x-back-office-icon name="qr" /> แสดง QR</a>
                                @else
                                    <form method="post" action="{{ route('back-office.tables.sessions.store', ['table' => $table, ...$listQuery]) }}" data-open-table data-table-name="{{ $table->name }}">
                                        @csrf
                                        <button type="submit" class="table-action" aria-label="เปิดรอบโต๊ะ {{ $table->name }}">เปิดรอบโต๊ะ</button>
                                    </form>
                                @endif
                                <a class="table-action table-action--plain" href="{{ route('back-office.tables.history', ['table' => $table, ...$searchQuery, ...$statusQuery, 'list_page' => $listQuery['page'] ?? null]) }}"
                                    aria-label="ประวัติรอบของ {{ $table->name }}">ประวัติ</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @include('back-office.tables.pagination', ['records' => $tables])
    </div>

    @if ($availableCount > 0)
        <dialog class="table-entry-dialog" aria-labelledby="open-table-heading" aria-describedby="open-table-name open-table-help" data-open-table-dialog>
            <form method="post" data-table-post data-pending-label="กำลังเปิดรอบ…">
                @csrf
                <div class="table-entry-dialog__body">
                    <h2 id="open-table-heading">ยืนยันการเปิดรอบโต๊ะ</h2>
                    <p class="table-entry-dialog__name" id="open-table-name" data-open-table-name></p>
                    <p id="open-table-help">เปิดรอบใหม่แล้วจะแสดง QR สำหรับสั่งอาหาร</p>
                    <p class="table-entry-dialog__feedback" role="status" data-table-feedback></p>
                </div>
                <footer class="table-entry-dialog__actions">
                    <button type="button" class="table-action" data-open-table-close autofocus>ยกเลิก</button>
                    <button type="submit" class="table-action table-action--primary">ยืนยันเปิดรอบ</button>
                </footer>
            </form>
        </dialog>
    @endif

    @if ($canAddTables)
        <dialog class="table-entry-dialog" aria-labelledby="add-table-heading" data-add-table-drawer
            @if (! $qrSession && ($errors->has('name') || request()->query('add') === '1')) open @endif>
            <form method="post" action="{{ route('back-office.tables.store') }}" data-table-post data-pending-label="กำลังบันทึกโต๊ะ…">
                @csrf
                <div class="table-entry-dialog__body">
                    <h2 id="add-table-heading">เพิ่มโต๊ะ</h2>
                    <div class="table-entry-dialog__field">
                        <label for="table-name">ชื่อโต๊ะ</label>
                        <input id="table-name" name="name" type="text" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="80" required autofocus
                            @error('name') aria-invalid="true" aria-describedby="table-name-error" @enderror>
                        @error('name')
                            <p id="table-name-error" class="table-entry-dialog__error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <p class="table-entry-dialog__feedback" role="status" data-table-feedback></p>
                </div>
                <footer class="table-entry-dialog__actions">
                    <a class="table-action" href="{{ $listUrl }}" data-add-table-close>ยกเลิก</a>
                    <button type="submit" class="table-action table-action--primary">บันทึกโต๊ะ</button>
                </footer>
            </form>
        </dialog>
    @endif
</x-back-office-workspace>
