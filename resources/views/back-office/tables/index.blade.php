<x-back-office-workspace title="โต๊ะและ QR">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
    </x-slot:head>

    <div class="workspace-heading">
        <div>
            <h1>โต๊ะและ QR</h1>
            <p>เปิดรอบเมื่อรับลูกค้า แล้วให้ลูกค้าสแกน QR เพื่อสั่งอาหาร</p>
        </div>
    </div>

    @if (session('status'))
        <p class="table-module-notice" role="status">{{ session('status') }}</p>
    @endif

    <section class="workspace-panel" aria-labelledby="tables-heading">
        <header class="workspace-panel__header">
            <h2 id="tables-heading">สถานะโต๊ะ</h2>
            <span class="workspace-panel__meta">{{ $tables->total() }} โต๊ะ</span>
        </header>

        @if ($tables->isEmpty())
            <p class="workspace-empty">ยังไม่มีโต๊ะในระบบ</p>
        @else
            <ul class="table-module-grid">
                @foreach ($tables as $table)
                    @php($activeSession = $table->activeSession)
                    <li class="table-module-card">
                        <div class="table-module-card__heading">
                            <h3><x-back-office-icon name="table" /> {{ $table->name }}</h3>
                            @if ($activeSession)
                                <span class="workspace-pill workspace-pill--pink">เปิดรอบอยู่</span>
                            @else
                                <span class="workspace-pill workspace-pill--shop">ว่าง</span>
                            @endif
                        </div>

                        @if ($activeSession)
                            <p>รอบ #{{ $activeSession->id }} · เปิด {{ $activeSession->opened_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }} น.</p>
                        @endif

                        <div class="table-module-actions">
                            @if ($activeSession)
                                <a class="table-module-button" href="{{ route('back-office.tables.sessions.qr', $activeSession) }}">แสดง QR</a>
                            @else
                                <form method="post" action="{{ route('back-office.tables.sessions.store', $table) }}">
                                    @csrf
                                    <button type="submit" class="table-module-button">เปิดรอบโต๊ะ</button>
                                </form>
                            @endif
                            <a class="table-module-link" href="{{ route('back-office.tables.history', $table) }}">ประวัติรอบ</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @include('back-office.tables.pagination', ['records' => $tables])
    </section>

    @if ($canAddTables)
        <section class="workspace-panel" aria-labelledby="add-table-heading">
            <header class="workspace-panel__header">
                <h2 id="add-table-heading">เพิ่มโต๊ะ</h2>
            </header>
            <form class="table-module-form" method="post" action="{{ route('back-office.tables.store') }}">
                @csrf
                <label for="table-name">ชื่อโต๊ะ</label>
                <div class="table-module-actions">
                    <input id="table-name" name="name" type="text" value="{{ old('name') }}" maxlength="80" required
                        @error('name') aria-invalid="true" aria-describedby="table-name-error" @enderror>
                    <button type="submit" class="table-module-button">เพิ่มโต๊ะ</button>
                </div>
                @error('name')
                    <p id="table-name-error" class="table-module-error">{{ $message }}</p>
                @enderror
            </form>
        </section>
    @endif
</x-back-office-workspace>
