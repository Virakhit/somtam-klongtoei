@extends('customer.layout', ['title' => 'บัญชีของฉัน'])

@section('content')
    <a href="{{ route('customer.orders.index') }}">ออเดอร์และรีวิวของฉัน</a>
    <form class="sign-in__form" action="{{ route('customer.profile.update') }}" method="post">
        @csrf
        @method('PATCH')
        <x-customer-account-field name="name" label="ชื่อ" :value="$member->name" icon="employee" autocomplete="name" maxlength="255" />
        <x-customer-account-field name="email" label="อีเมล" :value="$member->email" type="email" icon="user" autocomplete="email" maxlength="255" />
        <button class="sign-in__submit" type="submit">บันทึกข้อมูล</button>
    </form>
    <form class="sign-in__alternate" action="{{ route('customer.logout') }}" method="post">
        @csrf
        <button class="sign-in__secondary" type="submit">ออกจากระบบ</button>
    </form>
@endsection
