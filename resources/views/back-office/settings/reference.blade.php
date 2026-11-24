@php
    $qrUrl = app(\App\Services\Payments\ShopPaymentQr::class)->url();
    $contacts = ['phone', 'address', 'opening_hours'];
    $hasContacts = collect($contacts)->contains(fn ($field) => trim($values[$field]) !== '');
    $previewName = trim($values['name']);
    $emptyName = 'ยังไม่ได้ระบุชื่อร้าน';
@endphp

<aside class="shop-settings-reference" aria-label="ตรวจข้อมูลร้านและการชำระเงิน">
    <section class="shop-settings-panel shop-settings-section" aria-labelledby="shop-settings-preview">
        <h2 id="shop-settings-preview">ตัวอย่างหน้าสั่งอาหาร</h2>
        <div class="shop-settings-preview">
            <div class="shop-settings-preview-brand">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="โลโก้ร้าน" width="52" height="52">
                <strong data-settings-preview="name" data-empty-name="{{ $emptyName }}">{{ $previewName === '' ? $emptyName : $previewName }}</strong>
            </div>
            <p class="shop-settings-preview-empty" data-settings-preview-empty @if ($hasContacts) hidden @endif>
                เมื่อกรอกเบอร์โทร ที่อยู่ หรือเวลาเปิด ลูกค้าจะเห็นข้อมูลในส่วน “ข้อมูลร้าน”
            </p>
            <dl class="shop-settings-preview-contacts" data-settings-preview-contacts @unless ($hasContacts) hidden @endunless>
                @foreach ($contacts as $field)
                    <div @if (trim($values[$field]) === '') hidden @endif>
                        <dt>{{ $fields[$field]['label'] }}</dt>
                        <dd data-settings-preview="{{ $field }}">{{ trim($values[$field]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="shop-settings-panel shop-settings-section" aria-labelledby="shop-settings-payments">
        <h2 id="shop-settings-payments">วิธีชำระเงิน</h2>
        <dl class="shop-settings-payment-list">
            <div>
                <dt><x-back-office-icon name="wallet" /> เงินสด</dt>
                <dd>รับเงินที่ร้าน</dd>
            </div>
            <div>
                <dt><x-back-office-icon name="qr" /> โอนผ่าน QR</dt>
                <dd>{{ $qrUrl ? 'มีรูป QR ชำระเงิน' : 'ยังไม่มีรูป QR ชำระเงิน' }}</dd>
            </div>
        </dl>
        @if ($qrUrl)
            <details class="shop-settings-payment-image">
                <summary>ดูรูป QR ปัจจุบัน</summary>
                <img src="{{ $qrUrl }}" alt="รูป QR ชำระเงินของร้าน" width="144" height="144" loading="lazy" referrerpolicy="no-referrer">
            </details>
        @endif
        <a class="shop-settings-payment-link" href="{{ route('back-office.payments.index') }}">
            เปิดหน้าชำระเงิน <x-back-office-icon name="arrow-right" />
        </a>
    </section>
</aside>
