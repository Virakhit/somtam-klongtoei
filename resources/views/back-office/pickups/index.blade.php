@use('App\Services\Payments\CheckoutQuote')

<x-back-office-workspace title="คิวกลับบ้าน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/takeaway.css') }}">
    </x-slot:head>
    <div class="pickup-page pickup-staff">
        <header class="pickup-heading">
            <h1>คิวกลับบ้าน</h1>
            <a class="pickup-button pickup-button--secondary" href="{{ route('back-office.kitchen.index') }}">ดูจอครัว</a>
        </header>
        <nav class="pickup-tabs" aria-label="สถานะคิวกลับบ้าน">
            <a class="pickup-button pickup-button--secondary" href="{{ route('back-office.pickups.index') }}" @unless ($finished) aria-current="page" @endunless>คิวที่ต้องทำ</a>
            <a class="pickup-button pickup-button--secondary" href="{{ route('back-office.pickups.index', ['stage' => 'finished']) }}" @if ($finished) aria-current="page" @endif>ประวัติ</a>
        </nav>
        <section class="pickup-card" aria-label="รายการออเดอร์กลับบ้าน">
            @if ($orders->isEmpty())
                <p class="pickup-muted">{{ $finished ? 'ยังไม่มีประวัติออเดอร์กลับบ้าน' : 'ยังไม่มีออเดอร์กลับบ้านที่ต้องทำ' }}</p>
            @else
                <ul class="pickup-queue" role="list">
                    @foreach ($orders as $order)
                        <li>
                            <a href="{{ route('back-office.pickups.show', $order) }}">
                                <div>
                                    <strong>{{ $order->pickupNumber() }}</strong>
                                    <small>{{ $order->created_at->timezone('Asia/Bangkok')->format('d/m H:i') }} น.</small>
                                </div>
                                <div>
                                    <span class="pickup-state">{{ $order->status->pickupLabel() }}</span>
                                    <small>{{ CheckoutQuote::baht($order->total_satang) }} บาท</small>
                                </div>
                                <x-back-office-icon name="arrow-right" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <div class="pickup-pagination">@include('orders.pagination', ['pages' => $orders, 'label' => 'หน้าคิวกลับบ้าน'])</div>
    </div>
</x-back-office-workspace>
