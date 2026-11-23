@extends('customer.layout', ['title' => 'เข้าสู่ระบบสมาชิก'])

@section('content')
    <form class="sign-in__form" action="{{ route('customer.login.store') }}" method="post">
        @csrf
        @error('login')
            <p class="form-alert" role="alert">{{ $message }}</p>
        @enderror
        <x-customer-account-field name="email" label="อีเมล" type="email" icon="user" autocomplete="username" maxlength="255" />
        <x-customer-account-field name="password" label="รหัสผ่าน" type="password" icon="lock" autocomplete="current-password" />
        <button class="sign-in__submit" type="submit">เข้าสู่ระบบ</button>
    </form>
    <div class="sign-in__alternate">
        <a class="sign-in__secondary" href="{{ route('customer.register') }}">สมัครสมาชิก</a>
    </div>
@endsection
