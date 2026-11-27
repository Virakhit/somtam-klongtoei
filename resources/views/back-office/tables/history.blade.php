@php
    $listSearch = request()->query('q');
    $listStatus = request()->query('status');
    $listPage = filter_var(request()->query('list_page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
    $listQuery = array_filter([
        'q' => is_string($listSearch) ? mb_substr(trim($listSearch), 0, 80) : null,
        'status' => in_array($listStatus, ['available', 'open'], true) ? $listStatus : null,
        'page' => $listPage ?: null,
    ], fn ($value) => $value !== null && $value !== '');
    $sessions->appends(array_intersect_key($listQuery, ['q' => true, 'status' => true]) + ($listPage ? ['list_page' => $listPage] : []));
@endphp

<x-back-office-workspace title="ประวัติรอบโต๊ะ">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-tables.css') }}">
    </x-slot:head>

    <div class="table-ops table-history">
        <header class="table-history__heading">
            <a class="table-action table-action--plain table-history__back" href="{{ route('back-office.tables.index', $listQuery) }}">
                <x-back-office-icon name="arrow-right" /> กลับหน้าจัดการโต๊ะ
            </a>
            <h1>ประวัติรอบของ <span>{{ $table->name }}</span></h1>
        </header>

        <section class="table-history__ledger" aria-labelledby="table-history-sessions">
            <header class="table-history__summary">
                <h2 id="table-history-sessions">รอบบริการ <span>{{ $sessions->total() }} รอบ</span></h2>
                <p>ล่าสุดก่อน · เวลาไทย (UTC+7)</p>
            </header>

            @if ($sessions->total() === 0)
                <div class="table-ops__empty">
                    <h3>โต๊ะนี้ยังไม่มีประวัติรอบ</h3>
                    <p>ประวัติจะแสดงเมื่อเปิดรอบโต๊ะ</p>
                </div>
            @elseif ($sessions->isEmpty())
                <div class="table-ops__empty">
                    <h3>ไม่มีรอบในหน้านี้</h3>
                    <a class="table-action" href="{{ $sessions->url(1) }}">ดูรอบล่าสุด</a>
                </div>
            @else
                <ol class="table-history__records" role="list">
                    @foreach ($sessions as $session)
                        @php
                            $openedAt = $session->opened_at->tz('Asia/Bangkok');
                            $closedAt = $session->closed_at?->tz('Asia/Bangkok');
                        @endphp
                        <li class="table-history__record">
                            <div class="table-history__round">
                                <h3>รอบ #{{ $session->id }}</h3>
                                <span class="table-state table-state--{{ $closedAt ? 'closed' : 'open' }}">
                                    {{ $closedAt ? 'ปิดแล้ว' : 'เปิดรอบอยู่' }}
                                </span>
                                @if ($session->unpaid_closure_exists)
                                    <a class="table-action table-action--plain" href="{{ route('back-office.payments.index', ['session' => $session->id]) }}">ดูเหตุผลที่ปิดโดยไม่รับชำระ</a>
                                @endif
                            </div>
                            <dl class="table-history__times">
                                <div>
                                    <dt>เปิดรอบ</dt>
                                    <dd><time datetime="{{ $openedAt->toIso8601String() }}">{{ $openedAt->format('d/m/Y') }} <span>{{ $openedAt->format('H:i') }} น.</span></time></dd>
                                </div>
                                <div>
                                    <dt>ปิดรอบ</dt>
                                    <dd>
                                        @if ($closedAt)
                                            <time datetime="{{ $closedAt->toIso8601String() }}">{{ $closedAt->format('d/m/Y') }} <span>{{ $closedAt->format('H:i') }} น.</span></time>
                                        @else
                                            <span class="table-history__pending">ยังไม่ปิดรอบ</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                        </li>
                    @endforeach
                </ol>
            @endif

            @include('back-office.tables.pagination', ['records' => $sessions])
        </section>
    </div>
</x-back-office-workspace>
