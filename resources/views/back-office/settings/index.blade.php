@use('App\Enums\StockShortageMode')

@php
    $fields = [
        'name' => ['label' => 'ชื่อร้าน', 'type' => 'text', 'autocomplete' => 'organization', 'max' => 100],
        'phone' => ['label' => 'เบอร์โทรร้าน', 'type' => 'tel', 'autocomplete' => 'tel', 'max' => 30,
            'hint' => 'ใช้ตัวเลข 7–15 หลัก เช่น 02-123-4567'],
        'address' => ['label' => 'ที่อยู่ร้าน', 'type' => 'textarea', 'autocomplete' => 'street-address', 'max' => 500],
        'opening_hours' => ['label' => 'เวลาเปิดบริการ', 'type' => 'textarea', 'max' => 255,
            'hint' => 'เช่น อังคาร–อาทิตย์ 11:00–22:00 ปิดวันจันทร์'],
        'stock_shortage_mode' => ['label' => 'เมื่อวัตถุดิบไม่พอ', 'type' => 'select', 'max' => null,
            'options' => StockShortageMode::cases(),
            'hint' => 'ใช้สูตรอาหารและยอดสต็อกในระบบกับออเดอร์ QR, Mobile POS และกลับบ้าน'],
    ];
    $saved = [
        'name' => $shopProfile->displayName(),
        'stock_shortage_mode' => ($shopProfile->stock_shortage_mode ?? StockShortageMode::CheckManually)->value,
    ];
    $values = $invalid = [];
    $profileErrors = $errors->getBag('shopProfile');

    foreach (array_keys($fields) as $field) {
        $saved[$field] ??= $shopProfile->{$field} ?? '';
        $value = old('shopProfile.'.$field, $saved[$field]);
        $values[$field] = is_string($value) ? $value : '';
        if ($profileErrors->has($field)) {
            $invalid[$field] = $profileErrors->first($field);
        }
    }
@endphp

<x-back-office-workspace title="ตั้งค่าร้าน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-settings.css') }}">
        <link rel="stylesheet" href="{{ asset('css/shop-payment-settings.css') }}">
        <script src="{{ asset('js/back-office-settings.js') }}" defer></script>
        <script src="{{ asset('js/shop-payment-settings.js') }}" defer></script>
    </x-slot:head>

    <div class="shop-settings" data-shop-settings>
        <p class="workspace-visually-hidden" role="status" data-settings-progress></p>
        <header class="workspace-heading">
            <div>
                <h1>ตั้งค่าร้าน</h1>
                <p>แก้ข้อมูลร้านและช่องทางรับเงินที่ลูกค้าเห็น แล้วบันทึกทีละส่วน</p>
            </div>
        </header>

        <nav class="shop-settings-jump" aria-label="ไปยังส่วนตั้งค่า">
            <a href="#shop-settings-profile">ข้อมูลร้าน</a>
            <a href="#shop-payments">วิธีชำระเงิน</a>
            <a href="#shop-pay-qr">QR รับเงิน</a>
            <a href="#shop-pay-bank">บัญชีธนาคาร</a>
        </nav>

        <section class="shop-settings-profile" aria-labelledby="shop-settings-profile">
            <h2 id="shop-settings-profile" tabindex="-1">ข้อมูลร้าน</h2>

            @if (session('shop_profile_status'))
                <div class="workspace-feedback shop-settings-feedback shop-settings-feedback--success" role="status" tabindex="-1" data-settings-feedback>
                    <x-back-office-icon name="info" />
                    <p><strong>{{ session('shop_profile_status') }}</strong> ข้อมูลล่าสุดแสดงในหน้าสั่งอาหารแล้ว</p>
                </div>
            @endif

            @if ($invalid)
                <section class="workspace-feedback workspace-feedback--error shop-settings-feedback shop-settings-feedback--error"
                    role="alert" aria-labelledby="shop-settings-error-title" tabindex="-1" data-settings-feedback data-settings-error-summary>
                    <h3 id="shop-settings-error-title">ยังไม่ได้บันทึก กรุณาแก้ไขข้อมูล</h3>
                    <ul>
                        @foreach ($invalid as $field => $message)
                            <li data-settings-error-link="{{ $field }}">
                                <a href="#shop-{{ $field }}">{{ $fields[$field]['label'] }} · {{ $message }}</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="shop-settings-grid">
                <form class="shop-settings-panel shop-settings-form" method="post"
                    action="{{ route('back-office.settings.update') }}" data-shop-settings-form data-settings-draft-label="ข้อมูลร้าน">
                    @csrf
                    @method('PUT')

                    <section class="shop-settings-section" aria-labelledby="shop-settings-identity">
                        <h3 id="shop-settings-identity">ชื่อที่ใช้แสดง</h3>
                        <p>แสดงในระบบหลังร้านและหน้าสั่งอาหารของลูกค้า</p>
                        @include('back-office.settings.field', ['field' => 'name'])
                    </section>

                    <section class="shop-settings-section" aria-labelledby="shop-settings-contact">
                        <h3 id="shop-settings-contact">ข้อมูลติดต่อและเวลาเปิด</h3>
                        <p>ลูกค้าเปิดดูได้ในส่วน “ข้อมูลร้าน”</p>
                        <div class="shop-settings-contact">
                            @foreach (['phone', 'address', 'opening_hours'] as $field)
                                @include('back-office.settings.field', ['field' => $field])
                            @endforeach
                        </div>
                    </section>

                    <section class="shop-settings-section" aria-labelledby="shop-settings-stock">
                        <h3 id="shop-settings-stock">สต็อกและการรับออเดอร์</h3>
                        @include('back-office.settings.field', ['field' => 'stock_shortage_mode'])
                    </section>

                    <footer class="shop-settings-actions">
                        <p class="shop-settings-state" role="status" data-settings-state></p>
                        <div class="shop-settings-buttons">
                            <a class="workspace-button workspace-button--secondary"
                                href="{{ route(auth()->user()->back_office_role->dashboardRoute()) }}">กลับภาพรวม</a>
                            <button class="workspace-button shop-settings-save" type="submit"
                                data-settings-save>บันทึก</button>
                        </div>
                    </footer>
                </form>

                @include('back-office.settings.reference')
            </div>
        </section>

        @include('back-office.settings.payments.index')
    </div>
</x-back-office-workspace>
