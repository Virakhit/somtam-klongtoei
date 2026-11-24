@extends('customer.layout', ['title' => 'เข้าสู่ระบบสมาชิก', 'layoutClass' => 'customer-main--auth'])

@section('content')
    @php($selection = App\Services\Reviews\OrderClaim::guestSelection())
    <div class="customer-auth">
        @include('customer.partials.auth-visual')
        <div class="customer-auth__body">
            @include('customer.partials.auth-intro', [
                'title' => 'เข้าสู่ระบบสมาชิก',
                'subtitle' => 'ดูประวัติออเดอร์และรีวิวอาหารจากบัญชีของคุณ',
                'selection' => $selection,
                'nextStep' => 'หลังเข้าสู่ระบบ',
            ])

            <form class="customer-form" action="{{ route('customer.login.store') }}" method="post" data-customer-submit>
                @csrf
                @include('customer.partials.feedback', ['errorTitle' => 'เข้าสู่ระบบไม่สำเร็จ', 'errorFields' => ['email' => 'email', 'password' => 'password']])
                <x-customer-account-field name="email" label="อีเมล" type="email" autocomplete="username" maxlength="255" />
                <x-customer-account-field name="password" label="รหัสผ่าน" type="password" autocomplete="current-password" />
                <button class="customer-button customer-button--primary" type="submit" data-pending-label="กำลังเข้าสู่ระบบ…">เข้าสู่ระบบ</button>
            </form>

            @unless ($selection)
                <div class="customer-auth__alternate">
                    <span>ยังไม่มีบัญชี?</span>
                    <a class="customer-link" href="{{ route('customer.register') }}">สมัครสมาชิก</a>
                </div>
            @endunless
        </div>
    </div>
@endsection
