<x-back-office-workspace title="จัดการโต๊ะ">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
        @if ($canAddTables)
            <script src="{{ asset('js/back-office-tables.js') }}" defer></script>
        @endif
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

    <div class="workspace-heading">
        <div>
            <h1>จัดการโต๊ะ</h1>
            <p>ดูสถานะโต๊ะ เปิดรอบ และแสดง QR สำหรับสั่งอาหาร</p>
        </div>
    </div>

    <div class="table-management-heading">
        <h2>{{ config('app.name') }}</h2>
        <a class="table-module-button" href="{{ route('back-office.tables.index', $listQuery) }}">รีเฟรชรายการ</a>
    </div>

    @if (session('status'))
        <p class="table-module-notice" role="status">{{ session('status') }}</p>
    @endif

    <section class="table-management-panel" aria-labelledby="tables-heading">
        <header class="table-management-toolbar">
            <h3 id="tables-heading">โต๊ะ <span>({{ $tables->total() }})</span></h3>
            <form class="table-management-filters" method="get" action="{{ route('back-office.tables.index') }}">
                <label class="workspace-visually-hidden" for="table-search">ค้นหาชื่อโต๊ะ</label>
                <input id="table-search" name="q" type="search" value="{{ $search }}" maxlength="80" placeholder="ค้นหาชื่อโต๊ะ">
                <label class="workspace-visually-hidden" for="table-status">กรองสถานะโต๊ะ</label>
                <select id="table-status" name="status">
                    <option value="">ทุกสถานะ</option>
                    <option value="available" @selected($status === 'available')>ว่าง</option>
                    <option value="open" @selected($status === 'open')>เปิดรอบอยู่</option>
                </select>
                <button type="submit" class="table-module-button">ค้นหา</button>
                @if ($search !== '' || $status !== '')
                    <a class="table-module-link" href="{{ route('back-office.tables.index') }}">ล้างตัวกรอง</a>
                @endif
            </form>
            @if ($canAddTables)
                <a class="table-module-button table-module-button--primary" href="{{ route('back-office.tables.index', $listQuery + ['add' => '1']) }}"
                    aria-haspopup="dialog" data-add-table-open>เพิ่มโต๊ะ</a>
            @endif
        </header>

        @if ($tables->isEmpty())
            <p class="table-management-empty">
                {{ $search !== '' || $status !== '' ? 'ไม่พบโต๊ะที่ตรงกับตัวกรอง' : 'ยังไม่มีโต๊ะในระบบ' }}
            </p>
        @else
            <ul class="table-management-grid" role="list">
                @foreach ($tables as $table)
                    @php($activeSession = $table->activeSession)
                    <li class="table-management-card" @if ($activeSession) data-open @endif>
                        <div class="table-management-card__status">
                            <span class="table-management-card__icon"><x-back-office-icon name="table" /></span>
                            @if ($activeSession)
                                <span class="workspace-pill workspace-pill--pink">เปิดรอบอยู่</span>
                            @else
                                <span class="workspace-pill workspace-pill--shop">ว่าง</span>
                            @endif
                        </div>
                        <h4>{{ $table->name }}</h4>
                        @if ($activeSession)
                            <p class="table-management-card__session">
                                รอบ #{{ $activeSession->id }} ·
                                <time datetime="{{ $activeSession->opened_at->toIso8601String() }}">{{ $activeSession->opened_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }} น.</time>
                            </p>
                        @endif
                        <div class="table-management-actions">
                            @if ($activeSession)
                                <a class="table-module-button" href="{{ route('back-office.tables.sessions.qr', ['tableSession' => $activeSession, ...$listQuery]) }}"
                                    aria-label="แสดง QR สำหรับ {{ $table->name }}">แสดง QR</a>
                            @else
                                <form method="post" action="{{ route('back-office.tables.sessions.store', ['table' => $table, ...$listQuery]) }}">
                                    @csrf
                                    <button type="submit" class="table-module-button" aria-label="เปิดรอบโต๊ะ {{ $table->name }}">เปิดรอบโต๊ะ</button>
                                </form>
                            @endif
                            <a class="table-module-link" href="{{ route('back-office.tables.history', $table) }}"
                                aria-label="ประวัติรอบของ {{ $table->name }}">ประวัติรอบ</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @include('back-office.tables.pagination', ['records' => $tables])
    </section>

    @if ($canAddTables)
        <dialog class="table-management-drawer" aria-labelledby="add-table-heading" data-add-table-drawer
            @if (! $qrSession && ($errors->has('name') || request()->query('add') === '1')) open @endif>
            <form method="post" action="{{ route('back-office.tables.store') }}">
                @csrf
                <header>
                    <h2 id="add-table-heading">เพิ่มโต๊ะ</h2>
                    <a class="table-module-link" href="{{ route('back-office.tables.index', $listQuery) }}" data-add-table-close>ปิด</a>
                </header>
                <div class="table-management-drawer__body">
                    <label for="table-name">ชื่อโต๊ะ</label>
                    <input id="table-name" name="name" type="text" value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="80" required autofocus
                        @error('name') aria-invalid="true" aria-describedby="table-name-error" @enderror>
                    @error('name')
                        <p id="table-name-error" class="table-module-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <footer>
                    <a class="table-module-button" href="{{ route('back-office.tables.index', $listQuery) }}" data-add-table-close>ยกเลิก</a>
                    <button type="submit" class="table-module-button table-module-button--primary">บันทึกโต๊ะ</button>
                </footer>
            </form>
        </dialog>
    @endif
</x-back-office-workspace>
