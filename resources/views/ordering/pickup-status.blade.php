@use('App\Enums\OrderStatus')
@use('App\Services\Payments\CheckoutQuote')

<x-back-office-layout title="ติดตามออเดอร์กลับบ้าน" customer body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
        <link rel="stylesheet" href="{{ asset('css/takeaway.css') }}">
        <script src="{{ asset('js/pickup-status.js') }}" defer></script>
    </x-slot:head>

    <div class="self-order">
        <x-customer-masthead :table-name="$tableSession->table->name ?? null" />
        <main class="pickup-page pickup-customer" data-pickup-status="{{ $order->status->value }}"
            data-status-url="{{ route('takeaway.show', $order, absolute: false) }}">
            <header class="pickup-card pickup-pass">
                <h1>ออเดอร์กลับบ้าน</h1>
                <p>เลขรับอาหาร</p>
                <strong class="pickup-code">{{ $order->pickupNumber() }}</strong>
                <p class="pickup-handoff-note">แจ้งเลขนี้กับพนักงานเมื่อมารับอาหาร</p>
                <p class="pickup-state" role="status" data-pickup-label>{{ $order->status->pickupLabel() }}</p>
                <p data-pickup-offline class="pickup-muted" hidden>อัปเดตสถานะไม่ได้ <a href="{{ route('takeaway.show', $order) }}">โหลดหน้านี้ใหม่</a></p>
            </header>

            <section class="pickup-card" aria-labelledby="pickup-items">
                <h2 id="pickup-items">รายการอาหาร</h2>
                @include('orders.pickup-items')
                <p class="pickup-total" data-pickup-total @if ($totalSatang === null) hidden @endif>
                    <span data-pickup-total-label>{{ $order->status === OrderStatus::Served ? 'ยอดที่ชำระ' : 'ยอดที่ต้องชำระ' }}</span>
                    <strong data-pickup-amount>{{ $totalSatang === null ? '' : CheckoutQuote::baht($totalSatang).' บาท' }}</strong>
                </p>
                <p class="pickup-muted pickup-handoff-note">รับและชำระที่ร้าน</p>
            </section>
            <a class="pickup-button pickup-button--secondary" href="{{ route('takeaway.index') }}">สั่งกลับบ้านเพิ่ม</a>
        </main>
    </div>
</x-back-office-layout>
