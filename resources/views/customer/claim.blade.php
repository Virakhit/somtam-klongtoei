@extends('customer.layout', ['title' => 'ยืนยันการผูกออเดอร์'])

@section('content')
    @include('customer.partials.heading', [
        'icon' => 'receipt',
        'heading' => 'ยืนยันการเก็บออเดอร์',
        'description' => 'ตรวจรายการอาหารและบัญชีที่จะรับออเดอร์นี้ก่อนยืนยัน',
    ])

    <div class="customer-claim">
        <section class="customer-panel customer-order" aria-labelledby="order-title-{{ $order->id }}">
            @include('customer.partials.order-heading')
            <ul class="customer-order__items">
                @foreach ($order->items as $item)
                    <li>@include('customer.partials.order-item')</li>
                @endforeach
            </ul>
            <p class="customer-order-total"><span>ยอดออเดอร์</span><strong class="customer-amount">฿{{ number_format($order->chargedTotalSatang() / 100, 2) }}</strong></p>
        </section>

        <section class="customer-claim__destination" aria-labelledby="customer-claim-account">
            <h2 id="customer-claim-account">บัญชีที่จะรับออเดอร์</h2>
            <p class="customer-claim__email"><x-back-office-icon name="user" /> <strong>{{ auth()->user()->email }}</strong></p>
            <p>เมื่อยืนยัน ออเดอร์นี้จะแสดงในออเดอร์ของฉัน</p>
            @if ($deadline = $order->tableSession->closedRoundDeadline())
                <p>เก็บและรีวิวออเดอร์นี้ได้ถึง @include('customer.partials.review-deadline')</p>
            @endif

            <div class="customer-claim__actions" data-customer-action-group>
                <form method="post" action="{{ route('customer.claim.confirm', $order) }}" data-customer-submit>
                    @csrf
                    <button class="customer-button customer-button--primary" type="submit" data-pending-label="กำลังผูกออเดอร์…">ยืนยันเก็บออเดอร์นี้</button>
                </form>
                <form method="post" action="{{ route('customer.claim.cancel') }}" data-customer-submit>
                    @csrf
                    @method('DELETE')
                    <button class="customer-button customer-button--secondary" type="submit" data-pending-label="กำลังยกเลิก…">ยกเลิกการผูก</button>
                </form>
            </div>
        </section>
    </div>
@endsection
