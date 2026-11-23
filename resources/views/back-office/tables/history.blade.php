<x-back-office-workspace :title="'ประวัติรอบ · '.$table->name">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
    </x-slot:head>

    <div class="workspace-heading">
        <h1>ประวัติรอบ · {{ $table->name }}</h1>
        <a class="table-module-link" href="{{ route('back-office.tables.index') }}">กลับหน้ารายการโต๊ะ</a>
    </div>

    <section class="workspace-panel" aria-label="ประวัติรอบของโต๊ะ">
        @if ($sessions->isEmpty())
            <p class="workspace-empty">โต๊ะนี้ยังไม่มีประวัติรอบ</p>
        @else
            <div class="workspace-table-scroll" tabindex="0" role="region" aria-label="ตารางประวัติรอบ">
                <table class="workspace-data-table table-module-records">
                    <thead>
                        <tr>
                            <th scope="col">รอบ</th>
                            <th scope="col">เปิดรอบ</th>
                            <th scope="col">ปิดรอบ</th>
                            <th scope="col">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sessions as $session)
                            <tr>
                                <td>#{{ $session->id }}</td>
                                <td>{{ $session->opened_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }} น.</td>
                                <td>{{ $session->closed_at?->tz('Asia/Bangkok')->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>
                                    @if ($session->closed_at)
                                        <span class="workspace-pill workspace-pill--shop">ปิดแล้ว</span>
                                    @else
                                        <span class="workspace-pill workspace-pill--pink">เปิดรอบอยู่</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @include('back-office.tables.pagination', ['records' => $sessions])
    </section>
</x-back-office-workspace>
