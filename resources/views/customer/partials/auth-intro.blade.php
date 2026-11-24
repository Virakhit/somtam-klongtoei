@php
    $selection = App\Services\Reviews\OrderClaim::guestSelection();
@endphp

<header class="customer-auth__intro">
    <h1 id="customer-title">{{ $title }}</h1>
    <p>{{ $subtitle }}</p>
</header>

@if ($selection)
    <div class="customer-claim-note">
        <span class="customer-claim-note__mark">
            <x-back-office-icon name="receipt" />
        </span>
        <div>
            <strong>ออเดอร์ #{{ $selection['order'] }} รอยืนยัน</strong>
            <p>{{ $nextStep }} คุณจะได้ตรวจรายการก่อนเลือกว่าจะผูกออเดอร์นี้กับบัญชีหรือยกเลิก</p>
        </div>
    </div>
@endif
