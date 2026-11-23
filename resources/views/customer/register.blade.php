@extends('customer.layout', ['title' => 'สมัครสมาชิก'])

@section('content')
    <form class="sign-in__form" action="{{ route('customer.register.store') }}" method="post">
        @csrf
        <x-customer-account-field name="name" label="ชื่อ" icon="employee" autocomplete="name" maxlength="255" />
        <x-customer-account-field name="email" label="อีเมล" type="email" icon="user" autocomplete="email" maxlength="255" />
        <x-customer-account-field name="password" label="รหัสผ่าน (อย่างน้อย 12 ตัวอักษร ไม่เกิน 72 ไบต์)" type="password" icon="lock" autocomplete="new-password" minlength="12" />
        <x-customer-account-field name="password_confirmation" label="ยืนยันรหัสผ่าน" type="password" icon="lock" autocomplete="new-password" />
        <button class="sign-in__submit" type="submit">สมัครสมาชิก</button>
    </form>
    <div class="sign-in__alternate">
        <a class="sign-in__secondary" href="{{ route('customer.login') }}">เข้าสู่ระบบสมาชิก</a>
    </div>
@endsection
