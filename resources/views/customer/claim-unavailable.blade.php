@extends('customer.layout', ['title' => 'เก็บออเดอร์ไม่ได้'])

@section('content')
    @include('customer.partials.heading', [
        'icon' => 'info',
        'heading' => 'เก็บออเดอร์ไม่ได้',
        'description' => $reason,
    ])
    <section class="customer-panel">
        @can('access-customer-account')
            <a class="customer-button customer-button--secondary" href="{{ route('customer.orders.index') }}">ดูออเดอร์ของฉัน</a>
        @else
            <p>หากยังอยู่ที่ร้าน ขอ QR ของรอบปัจจุบันจากพนักงานเพื่อเปิดเมนูอีกครั้ง</p>
        @endcan
    </section>
@endsection
