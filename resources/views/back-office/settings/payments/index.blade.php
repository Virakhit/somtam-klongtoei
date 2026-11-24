@php
    $fieldLabels = [
        'qr_image' => 'รูป QR รับเงิน',
        'bank_name' => 'ธนาคาร',
        'account_holder' => 'ชื่อบัญชี',
        'account_number' => 'เลขบัญชี',
    ];
@endphp

<section class="shop-pay-settings" aria-labelledby="shop-payments" data-shop-pay-settings>
    <header class="shop-pay-heading">
        <h2 id="shop-payments" tabindex="-1">วิธีชำระเงิน</h2>
        <p>ร้านรับเงินสดผ่านพนักงานที่โต๊ะ ส่วนการโอนจะแสดงให้ลูกค้าเมื่อมียอดต้องชำระและมีช่องทางที่ตั้งไว้</p>
    </header>
    <p class="workspace-visually-hidden" role="status" data-shop-pay-progress></p>
    <div class="shop-pay-grid">
        @include('back-office.settings.payments.qr')
        @include('back-office.settings.payments.bank')
    </div>
</section>
