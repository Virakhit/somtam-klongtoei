@php
    $total = $counts->sum();
    $newAccounts = array_sum(array_column($activity, 'value'));
@endphp

<header class="overview-heading">
    <div>
        <h1>ภาพรวมระบบ</h1>
        <p>จัดการงานหน้าร้าน ติดตามข้อผิดพลาด และดูแลบัญชี</p>
    </div>
    <a href="{{ route('back-office.accounts.index') }}" class="overview-button overview-button--secondary">
        <x-back-office-icon name="users" /> จัดการบัญชี
    </a>
</header>

<nav class="overview-section" aria-labelledby="admin-shortcuts-heading">
    <h2 id="admin-shortcuts-heading">ทางลัดหน้าร้าน</h2>

    <div class="overview-admin-shortcuts">
        <x-dashboard-action :href="route('back-office.tables.index', ['status' => 'available'])" label="เปิดโต๊ะ" icon="table" :primary="true">
            เลือกโต๊ะว่าง
        </x-dashboard-action>
        <x-dashboard-action :href="route('back-office.payments.index')" label="ชำระเงิน" icon="wallet" class="overview-admin-shortcuts__payment">
            เลือกโต๊ะเพื่อคิดเงิน
        </x-dashboard-action>
        <x-dashboard-action :href="route('back-office.orders.index')" label="ออเดอร์ / POS" icon="receipt" />
        <x-dashboard-action :href="route('back-office.kitchen.index')" label="จอครัว" icon="kitchen" />
    </div>
</nav>

<section class="overview-section" aria-labelledby="monitoring-heading">
    <header class="overview-section__head">
        <h2 id="monitoring-heading">เฝ้าระวังระบบ</h2>
    </header>
    <div class="overview-columns overview-columns--monitoring">
        @include('back-office.workspace-alerts', ['alertHeadingLevel' => 3])

        <section class="overview-panel" id="activity" aria-labelledby="activity-heading">
            <header class="overview-section__head">
                <div>
                    <h3 id="activity-heading">บัญชีใหม่รายวัน</h3>
                    <p>{{ $activity[0]['label'] }} – {{ $activity[array_key_last($activity)]['label'] }} · เวลาไทย</p>
                </div>
                <span class="overview-total">{{ number_format($newAccounts) }} บัญชีใน 7 วัน</span>
            </header>
            @if ($newAccounts > 0)
                <x-dashboard-chart :items="$activity" unit="บัญชี" />
            @else
                <p class="overview-empty">ไม่มีบัญชีใหม่ในช่วง 7 วันนี้</p>
            @endif
        </section>
    </div>
</section>

<section class="overview-section" aria-labelledby="manage-heading">
    <header class="overview-section__head">
        <h2 id="manage-heading">การจัดการบัญชี</h2>
    </header>
    <div class="overview-columns overview-columns--accounts">
        <section class="overview-panel" aria-labelledby="role-summary-heading">
            <header class="overview-section__head">
                <div>
                    <h3 id="role-summary-heading">บัญชีหลังร้านตามสิทธิ์</h3>
                    <p>ทั้งหมด {{ number_format($total) }} บัญชี</p>
                </div>
            </header>
            <ul class="overview-roles">
                @foreach ($roles as $accountRole)
                    <li>
                        <a href="{{ route('back-office.accounts.index', ['account' => $accountRole->value]) }}" data-account-role="{{ $accountRole->value }}">
                            <x-back-office-icon :name="$accountRole->value" />
                            <strong>{{ $accountRole->label() }}</strong>
                            <span>{{ number_format($counts->get($accountRole->value, 0)) }} บัญชี</span>
                            <x-back-office-icon name="arrow-right" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="overview-panel" id="accounts" aria-labelledby="accounts-heading">
            <header class="overview-section__head">
                <h3 id="accounts-heading">บัญชีที่สร้างล่าสุด</h3>
                <a href="{{ route('back-office.accounts.index', ['account' => $selected?->value]) }}" class="overview-text-link">
                    ดูบัญชีทั้งหมด <x-back-office-icon name="arrow-right" />
                </a>
            </header>
            <nav class="overview-filters overview-account-filters" aria-label="กรองบัญชีตามประเภท">
                <a href="{{ route('back-office.admin') }}#accounts" @if ($selected === null) aria-current="page" @endif>ทั้งหมด</a>
                @foreach ($roles as $accountRole)
                    <a href="{{ route('back-office.admin', ['account' => $accountRole->value]) }}#accounts" @if ($selected === $accountRole) aria-current="page" @endif>{{ $accountRole->label() }}</a>
                @endforeach
            </nav>

            @if ($recentAccounts->isEmpty())
                <p class="overview-empty">ยังไม่มีบัญชีในประเภทนี้</p>
            @else
                <table class="overview-records overview-records--accounts">
                    <thead><tr><th scope="col">บัญชี</th><th scope="col">สิทธิ์</th><th scope="col">วันที่สร้าง</th></tr></thead>
                    <tbody>
                        @foreach ($recentAccounts as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong><small>{{ $account->email }}</small></td>
                                <td>{{ $account->back_office_role->label() }}</td>
                                <td>{{ $account->created_at?->tz('Asia/Bangkok')->locale('th')->translatedFormat('j M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</section>
