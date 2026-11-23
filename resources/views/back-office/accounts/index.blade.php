@php
    $title = count($roles) === 1 ? 'บัญชีพนักงาน' : 'บัญชีผู้ใช้และสิทธิ์';
@endphp

<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-accounts.css') }}">
    </x-slot:head>

    <div class="workspace-heading">
        <div>
            <h1>{{ $title }}</h1>
            <p>ค้นหาบัญชี ตรวจสิทธิ์ และจัดการสถานะการใช้งาน</p>
        </div>
    </div>

    <section class="workspace-panel accounts-panel" aria-labelledby="account-list">
        <header class="workspace-panel__header">
            <h2 id="account-list">รายการบัญชี</h2>
            <span class="workspace-panel__meta">{{ number_format($accounts->total()) }} บัญชี</span>
        </header>

        <form action="{{ route('back-office.accounts.index') }}" method="get" class="accounts-filters">
            <label class="accounts-field accounts-field--search">
                ค้นหาบัญชี
                <input type="search" name="q" value="{{ $search }}" maxlength="150" placeholder="ชื่อหรืออีเมล">
            </label>
            @if (count($roles) > 1)
                <label class="accounts-field">
                    สิทธิ์
                    <select name="account">
                        <option value="">ทุกสิทธิ์</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($selectedRole === $role)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="accounts-field">
                สถานะ
                <select name="status">
                    <option value="">ทุกสถานะ</option>
                    <option value="active" @selected($status === 'active')>ใช้งานได้</option>
                    <option value="suspended" @selected($status === 'suspended')>ระงับแล้ว</option>
                </select>
            </label>
            <label class="accounts-field">
                วันที่สร้าง
                <select name="created">
                    <option value="">ทุกช่วงเวลา</option>
                    <option value="last-7-days" @selected($recentOnly)>7 วันล่าสุด</option>
                </select>
            </label>
            <div class="accounts-actions">
                <button class="accounts-button accounts-button--primary" type="submit">ค้นหา</button>
                @if ($search !== '' || $selectedRole || $status || $recentOnly)
                    <a class="accounts-button" href="{{ route('back-office.accounts.index') }}">ล้างตัวกรอง</a>
                @endif
            </div>
        </form>

        @if ($accounts->isEmpty())
            <p class="workspace-empty">ไม่พบบัญชีตามรายการที่ค้นหา</p>
        @else
            <div class="workspace-table-scroll" role="region" aria-labelledby="account-list" tabindex="0">
                <table class="workspace-data-table accounts-table">
                    <thead>
                        <tr>
                            <th scope="col">บัญชี</th>
                            <th scope="col">สิทธิ์</th>
                            <th scope="col">สถานะ</th>
                            <th scope="col">วันที่สร้าง</th>
                            <th scope="col"><span class="workspace-visually-hidden">จัดการ</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong><small>{{ $account->email }}</small></td>
                                <td><span class="workspace-pill workspace-pill--{{ $account->back_office_role->value }}">{{ $account->back_office_role->label() }}</span></td>
                                <td>
                                    @if ($account->isBackOfficeSuspended())
                                        <span class="workspace-pill workspace-pill--pink">ระงับแล้ว</span>
                                    @else
                                        <span class="workspace-pill workspace-pill--served">ใช้งานได้</span>
                                    @endif
                                </td>
                                <td>{{ $account->created_at?->tz('Asia/Bangkok')->locale('th')->translatedFormat('j M Y') ?? '—' }}</td>
                                <td>
                                    <a class="accounts-button" href="{{ route('back-office.accounts.edit', $account) }}" aria-label="แก้ไขบัญชี {{ $account->name }}">แก้ไข</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($accounts->hasPages())
            <nav class="accounts-pagination" aria-label="หน้ารายการบัญชี">
                @if ($accounts->previousPageUrl())
                    <a class="accounts-button" href="{{ $accounts->previousPageUrl() }}" rel="prev">ก่อนหน้า</a>
                @endif
                <span>หน้า {{ $accounts->currentPage() }} จาก {{ $accounts->lastPage() }}</span>
                @if ($accounts->nextPageUrl())
                    <a class="accounts-button" href="{{ $accounts->nextPageUrl() }}" rel="next">ถัดไป</a>
                @endif
            </nav>
        @endif
    </section>
</x-back-office-workspace>
