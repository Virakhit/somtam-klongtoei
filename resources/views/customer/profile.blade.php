@extends('customer.layout', ['title' => 'บัญชีของฉัน'])

@section('content')
    @include('customer.partials.heading', [
        'icon' => 'user',
        'heading' => 'บัญชีของฉัน',
        'description' => 'แก้ไขชื่อและอีเมลที่ใช้เข้าสู่ระบบ',
    ])

    <div class="customer-profile">
        <section class="customer-panel" aria-labelledby="customer-profile-title">
            <h2 id="customer-profile-title">ข้อมูลส่วนตัว</h2>
            <form class="customer-form" action="{{ route('customer.profile.update') }}" method="post" data-customer-submit>
                @csrf
                @method('PATCH')
                @include('customer.partials.feedback', ['errorTitle' => 'บันทึกข้อมูลไม่สำเร็จ', 'errorFields' => ['name' => 'name', 'email' => 'email']])
                <x-customer-account-field name="name" label="ชื่อ" :value="$member->name" autocomplete="name" maxlength="255" />
                <x-customer-account-field name="email" label="อีเมล" :value="$member->email" type="email" autocomplete="email" maxlength="255" />
                <button class="customer-button customer-button--primary" type="submit" data-pending-label="กำลังบันทึก…">บันทึกข้อมูล</button>
            </form>
        </section>

        <section class="customer-logout" aria-labelledby="customer-logout-title">
            <h2 id="customer-logout-title">ใช้อุปกรณ์ร่วมกับผู้อื่น?</h2>
            <p>ออกจากระบบเมื่อใช้งานเสร็จ เพื่อป้องกันผู้อื่นเข้าถึงบัญชีของคุณ</p>
            <form action="{{ route('customer.logout') }}" method="post" data-customer-submit>
                @csrf
                <button class="customer-button customer-button--secondary" type="submit" data-pending-label="กำลังออกจากระบบ…">
                    <x-back-office-icon name="logout" /> <span>ออกจากระบบ</span>
                </button>
            </form>
        </section>
    </div>
@endsection
