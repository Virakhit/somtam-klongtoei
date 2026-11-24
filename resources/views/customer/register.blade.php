@extends('customer.layout', ['title' => 'สมัครสมาชิก', 'layoutClass' => 'customer-main--auth'])

@section('content')
    @php($selection = App\Services\Reviews\OrderClaim::guestSelection())
    <div class="customer-auth">
        @include('customer.partials.auth-visual')
        <div class="customer-auth__body">
            @include('customer.partials.auth-intro', [
                'title' => 'สมัครสมาชิก',
                'subtitle' => 'เก็บออเดอร์ที่เลือกผูกและรีวิวอาหารหลังปิดรอบโต๊ะ',
                'selection' => $selection,
                'nextStep' => 'หลังสมัครสมาชิก',
            ])

            <form class="customer-form" action="{{ route('customer.register.store') }}" method="post" data-customer-submit>
                @csrf
                @include('customer.partials.feedback', ['errorTitle' => 'สมัครสมาชิกไม่สำเร็จ', 'errorFields' => [
                    'name' => 'name', 'email' => 'email', 'password' => 'password', 'password_confirmation' => 'password_confirmation',
                ]])
                <x-customer-account-field name="name" label="ชื่อ" autocomplete="name" maxlength="255" />
                <x-customer-account-field name="email" label="อีเมล" type="email" autocomplete="email" maxlength="255" />
                <x-customer-account-field name="password" label="รหัสผ่าน" type="password" autocomplete="new-password"
                    minlength="12" hint="อย่างน้อย 12 ตัวอักษร และไม่เกิน 72 ไบต์" />
                <x-customer-account-field name="password_confirmation" label="ยืนยันรหัสผ่าน" type="password" autocomplete="new-password" />
                <button class="customer-button customer-button--primary" type="submit" data-pending-label="กำลังสร้างบัญชี…">สมัครสมาชิก</button>
            </form>

            @unless ($selection)
                <div class="customer-auth__alternate">
                    <span>มีบัญชีอยู่แล้ว?</span>
                    <a class="customer-link" href="{{ route('customer.login') }}">เข้าสู่ระบบสมาชิก</a>
                </div>
            @endunless
        </div>
    </div>
@endsection
