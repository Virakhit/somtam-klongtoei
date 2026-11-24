@php
    $isShop = count($roles) === 1;
    $canCreate = auth()->user()->can('createEmployeeAccount', \App\Models\User::class);
    $title = $isShop ? 'บัญชีพนักงาน' : 'บัญชีผู้ใช้และสิทธิ์';
    $filters = array_filter([
        'q' => $search,
        'account' => $selectedRole?->value,
        'status' => $status,
        'created' => $recentOnly ? 'last-7-days' : null,
    ], fn ($value) => $value !== null && $value !== '');
    $listContext = $filters + ($accounts->currentPage() > 1 ? ['page' => $accounts->currentPage()] : []);
@endphp

<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-accounts.css') }}">
        <script src="{{ asset('js/back-office-accounts.js') }}" defer></script>
    </x-slot:head>

    <div class="account-ui accounts-page">
        <header class="accounts-heading accounts-list-heading">
            <h1>{{ $title }}</h1>
            @if ($canCreate)
                <a class="accounts-button accounts-button--primary" href="{{ route('back-office.accounts.create') }}">
                    <x-back-office-icon name="plus" /> เพิ่มบัญชีพนักงาน
                </a>
            @endif
        </header>

        <div class="accounts-panel">
            <form action="{{ route('back-office.accounts.index') }}" method="get" class="accounts-filters" role="search" aria-label="ค้นหาบัญชี" data-account-form>
                <div class="accounts-field accounts-search-field">
                    <label for="accounts-search">ค้นหาบัญชี</label>
                    <input id="accounts-search" type="search" name="q" value="{{ $search }}" maxlength="150" autocomplete="off" placeholder="ชื่อผู้ใช้ ชื่อ หรืออีเมล">
                </div>

                <div class="accounts-filter-fields">
                    @unless ($isShop)
                        <div class="accounts-field">
                            <label for="accounts-role">สิทธิ์</label>
                            <select id="accounts-role" name="account">
                                <option value="">ทุกสิทธิ์</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" @selected($selectedRole === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endunless
                    <div class="accounts-field">
                        <label for="accounts-status">สถานะ</label>
                        <select id="accounts-status" name="status">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" @selected($status === 'active')>ยังไม่ระงับ</option>
                            <option value="suspended" @selected($status === 'suspended')>ระงับแล้ว</option>
                        </select>
                    </div>
                    <div class="accounts-field">
                        <label for="accounts-created">วันที่สร้าง</label>
                        <select id="accounts-created" name="created">
                            <option value="">ทุกช่วงเวลา</option>
                            <option value="last-7-days" @selected($recentOnly)>7 วันล่าสุด</option>
                        </select>
                    </div>
                </div>

                <button @class(['accounts-button', 'accounts-button--primary' => ! $canCreate]) type="submit" data-pending-text="กำลังค้นหา…">ค้นหา</button>
            </form>

            <section aria-labelledby="account-list">
                <header class="accounts-results">
                    <div>
                        <h2 id="account-list">รายการบัญชี</h2>
                        <p>{{ number_format($accounts->total()) }} บัญชี{{ $filters ? 'ตามเงื่อนไขที่เลือก' : '' }}</p>
                    </div>
                    @if ($filters && $accounts->isNotEmpty())
                        <a class="accounts-button accounts-button--quiet" href="{{ route('back-office.accounts.index') }}">ล้างตัวกรอง</a>
                    @endif
                </header>

                @if ($accounts->isEmpty())
                    <div class="accounts-empty">
                        @if ($accounts->total() > 0)
                            <h3>ไม่มีรายการในหน้านี้</h3>
                            <a class="accounts-button" href="{{ $accounts->url(1) }}">กลับไปหน้าแรกของรายการ</a>
                        @elseif ($filters)
                            <h3>ไม่พบบัญชีที่ตรงกับการค้นหา</h3>
                            <p>ลองใช้ชื่อผู้ใช้ ชื่อ หรืออีเมลบางส่วน หรือเปลี่ยนตัวกรอง</p>
                            <a class="accounts-button" href="{{ route('back-office.accounts.index') }}">ล้างตัวกรอง</a>
                        @else
                            <h3>{{ $isShop ? 'ยังไม่มีบัญชีพนักงาน' : 'ยังไม่มีบัญชีหลังร้าน' }}</h3>
                            <p>บัญชีจะแสดงที่นี่เมื่อมีการสร้างในระบบ</p>
                        @endif
                    </div>
                @else
                    <table class="accounts-table" role="table" aria-labelledby="account-list">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th role="columnheader" scope="col">บัญชี</th>
                                <th role="columnheader" scope="col">สิทธิ์</th>
                                <th role="columnheader" scope="col">สถานะ</th>
                                <th role="columnheader" scope="col">วันที่สร้าง</th>
                                <th role="columnheader" scope="col"><span class="accounts-sr-only">จัดการ</span></th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($accounts as $account)
                                <tr role="row">
                                    <th role="rowheader" scope="row" class="accounts-row-name">
                                        <strong>{{ $account->name }}</strong>
                                        @if ($account->username === null || $account->username !== $account->name)
                                            <span>{{ $account->username ?? $account->email }}</span>
                                        @endif
                                    </th>
                                    <td role="cell" class="accounts-row-role">
                                        <span class="accounts-cell-label" aria-hidden="true">สิทธิ์</span>
                                        <span class="accounts-role">{{ $account->back_office_role->label() }}</span>
                                    </td>
                                    <td role="cell" class="accounts-row-status">
                                        <span class="accounts-cell-label" aria-hidden="true">สถานะ</span>
                                        @include('back-office.accounts.status', ['account' => $account])
                                    </td>
                                    <td role="cell" class="accounts-row-date">
                                        <span class="accounts-cell-label" aria-hidden="true">วันที่สร้าง</span>
                                        @if ($account->created_at)
                                            <time datetime="{{ $account->created_at->toIso8601String() }}">{{ $account->created_at->tz('Asia/Bangkok')->locale('th')->translatedFormat('j M Y') }}</time>
                                        @else
                                            <span>ไม่มีข้อมูล</span>
                                        @endif
                                    </td>
                                    <td role="cell" class="accounts-row-action">
                                        <a class="accounts-button accounts-button--quiet" href="{{ route('back-office.accounts.edit', ['account' => $account] + ($listContext ? ['from' => $listContext] : [])) }}" aria-label="แก้ไขบัญชี {{ $account->name }}">แก้ไข</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($accounts->hasPages() && $accounts->isNotEmpty())
                    <nav class="accounts-pagination" aria-label="หน้ารายการบัญชี">
                        <span>หน้า {{ $accounts->currentPage() }} จาก {{ $accounts->lastPage() }}</span>
                        <div class="accounts-actions">
                            @if ($accounts->previousPageUrl())
                                <a class="accounts-button" href="{{ $accounts->previousPageUrl() }}" rel="prev">ก่อนหน้า</a>
                            @endif
                            @if ($accounts->nextPageUrl())
                                <a class="accounts-button" href="{{ $accounts->nextPageUrl() }}" rel="next">ถัดไป</a>
                            @endif
                        </div>
                    </nav>
                @endif
            </section>
        </div>
        <p class="accounts-sr-only" role="status" data-account-progress></p>
    </div>
</x-back-office-workspace>
