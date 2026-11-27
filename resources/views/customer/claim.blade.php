@extends('customer.layout', ['title' => 'ยืนยันการผูกออเดอร์'])

@section('content')
    @include('customer.partials.heading', [
        'icon' => 'receipt',
        'heading' => 'ยืนยันการเก็บออเดอร์',
        'description' => 'ตรวจรายการอาหารและยืนยันทีละออเดอร์เพื่อเก็บไว้ในบัญชีของคุณ',
    ])

    @include('customer.partials.feedback')

    <div class="customer-claim" data-customer-action-group>
        <div class="customer-claim__orders">
            @foreach ($orders as $order)
                <section class="customer-panel customer-order" aria-labelledby="order-title-{{ $order->id }}">
                    @include('customer.partials.order-heading')
                    <ul class="customer-order__items">
                        @foreach ($order->items as $item)
                            <li>@include('customer.partials.order-item')</li>
                        @endforeach
                    </ul>
                    <p class="customer-order-total"><span>ยอดออเดอร์</span><strong class="customer-amount">฿{{ number_format($order->chargedTotalSatang() / 100, 2) }}</strong></p>
                    @if ($deadline = $order->tableSession->closedRoundDeadline())
                        <p>เก็บและรีวิวออเดอร์นี้ได้ถึง @include('customer.partials.review-deadline')</p>
                    @endif

                    <form class="customer-claim__actions" method="post" action="{{ route('customer.claim.confirm', $order) }}" data-customer-submit>
                        @csrf
                        <button class="customer-button customer-button--primary" type="submit" data-pending-label="กำลังผูกออเดอร์…">ยืนยันเก็บออเดอร์นี้</button>
                    </form>
                </section>
            @endforeach

            @if ($unavailable)
                <ul class="customer-feedback" role="status">
                    @foreach ($unavailable as $id => $message)
                        <li>ออเดอร์ #{{ $id }} · {{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <section class="customer-claim__destination" aria-labelledby="customer-claim-account">
            <h2 id="customer-claim-account">บัญชีที่จะรับออเดอร์</h2>
            <p class="customer-claim__email"><x-back-office-icon name="user" /> <strong>{{ auth()->user()->email }}</strong></p>
            <form class="customer-claim__actions" method="post" action="{{ route('customer.claim.cancel') }}" data-customer-submit>
                @csrf
                @method('DELETE')
                <button class="customer-button customer-button--secondary" type="submit" data-pending-label="กำลังยกเลิก…">ยกเลิกรายการที่เหลือ</button>
            </form>
        </section>
    </div>
@endsection
