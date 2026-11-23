@extends('customer.layout', ['title' => 'ยืนยันการผูกออเดอร์'])

@section('content')
    <p>ผูกออเดอร์ #{{ $order->id }} กับบัญชี {{ auth()->user()->email }}</p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->menu_item_name }} × {{ $item->quantity }}</li>
        @endforeach
    </ul>
    <form method="post" action="{{ route('customer.claim.confirm', $order) }}">
        @csrf
        <button class="sign-in__submit" type="submit">ยืนยันผูกออเดอร์นี้</button>
    </form>
    <form method="post" action="{{ route('customer.claim.cancel') }}">
        @csrf
        @method('DELETE')
        <button class="sign-in__secondary" type="submit">ยกเลิก</button>
    </form>
@endsection
