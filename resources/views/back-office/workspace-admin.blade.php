@php
    $total = $counts->sum();
    $roleDetails = [
        'shop' => ['description' => 'เข้าถึง Dashboard ร้านค้า', 'tone' => 'red'],
        'admin' => ['description' => 'ดูภาพรวมบัญชีและสิทธิ์ของระบบ', 'tone' => 'lilac'],
        'employee' => ['description' => 'เข้าผ่านหน้าเข้าสู่ระบบพนักงาน', 'tone' => 'gold'],
    ];
@endphp

<div class="workspace-heading">
    <div>
        <h1>ภาพรวมระบบ</h1>
        <p>สรุปบัญชีหลังร้านตามสิทธิ์และการสร้างบัญชีในช่วง 7 วันที่ผ่านมา</p>
    </div>
</div>

<div class="workspace-metrics">
    <x-dashboard-metric label="บัญชีหลังร้านทั้งหมด" icon="users">
        {{ number_format($total) }} <small>บัญชี</small>
        <x-slot:foot>รวม 3 ประเภทบัญชี</x-slot:foot>
    </x-dashboard-metric>
    <x-dashboard-metric label="บัญชีร้านค้า" icon="shop" tone="red">
        {{ number_format($counts->get('shop', 0)) }} <small>บัญชี</small>
        <x-slot:foot>สิทธิ์ผู้ดูแลร้าน</x-slot:foot>
    </x-dashboard-metric>
    <x-dashboard-metric label="บัญชีพนักงาน" icon="employee" tone="gold">
        {{ number_format($counts->get('employee', 0)) }} <small>บัญชี</small>
        <x-slot:foot>ทางเข้าสำหรับพนักงาน</x-slot:foot>
    </x-dashboard-metric>
    <x-dashboard-metric label="ผู้ดูแลระบบ" icon="admin" tone="lilac">
        {{ number_format($counts->get('admin', 0)) }} <small>บัญชี</small>
        <x-slot:foot>สิทธิ์ผู้ดูแลระบบ</x-slot:foot>
    </x-dashboard-metric>
</div>

@include('back-office.workspace-shortcuts')

<div class="workspace-grid workspace-grid--admin">
    <section class="workspace-panel" id="accounts" aria-labelledby="accounts-heading">
        <header class="workspace-panel__header">
            <h2 id="accounts-heading">บัญชีที่สร้างล่าสุด</h2>
            <span class="workspace-panel__meta">{{ $selected?->label() ?? 'ทุกสิทธิ์' }}</span>
        </header>
        <nav class="workspace-filters workspace-account-filters" aria-label="กรองบัญชีตามประเภท">
            <a href="{{ route('back-office.admin').'#accounts' }}" @if ($selected === null) aria-current="page" @endif>ทั้งหมด</a>
            @foreach ($roles as $accountRole)
                <a href="{{ route('back-office.admin', ['account' => $accountRole->value]).'#accounts' }}" @if ($selected === $accountRole) aria-current="page" @endif>{{ $accountRole->label() }}</a>
            @endforeach
        </nav>
        @if ($recentAccounts->isEmpty())
            <p class="workspace-empty">ยังไม่มีบัญชีในประเภทนี้</p>
        @else
            <div class="workspace-table-scroll" role="region" aria-labelledby="accounts-heading" tabindex="0">
                <table class="workspace-records workspace-records--accounts">
                    <thead>
                        <tr><th scope="col">บัญชี</th><th scope="col">สิทธิ์</th><th scope="col">วันที่สร้าง</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentAccounts as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong><small>{{ $account->email }}</small></td>
                                <td><span class="workspace-pill workspace-pill--{{ $account->back_office_role->value }}">{{ $account->back_office_role->label() }}</span></td>
                                <td>{{ $account->created_at?->tz('Asia/Bangkok')->locale('th')->translatedFormat('j M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="workspace-admin-aside">
        <section class="workspace-panel" aria-labelledby="account-roles-heading">
            <header class="workspace-panel__header">
                <h2 id="account-roles-heading">สิทธิ์ในระบบหลังร้าน</h2>
            </header>
            <ul class="workspace-roles">
                @foreach ($roles as $accountRole)
                    <li class="tone-{{ $roleDetails[$accountRole->value]['tone'] }}">
                        <span class="workspace-roles__icon"><x-back-office-icon :name="$accountRole->value" /></span>
                        <div><strong>{{ $accountRole->label() }}</strong><small>{{ $roleDetails[$accountRole->value]['description'] }}</small></div>
                        <a href="{{ route('back-office.admin', ['account' => $accountRole->value]).'#accounts' }}" aria-label="ดูบัญชี{{ $accountRole->label() }}">
                            {{ number_format($counts->get($accountRole->value, 0)) }} <x-back-office-icon name="arrow-right" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="workspace-panel workspace-panel--activity" id="activity" aria-labelledby="activity-heading">
            <header class="workspace-panel__header">
                <h2 id="activity-heading">บัญชีใหม่รายวัน</h2>
                <span class="workspace-panel__meta">{{ number_format(array_sum(array_column($activity, 'value'))) }} บัญชีใน 7 วัน</span>
            </header>
            <x-dashboard-chart :items="$activity" unit="บัญชี" />
        </section>
    </div>
</div>
