<section class="shop-pay-panel" aria-labelledby="shop-pay-qr">
    <header class="shop-pay-section-heading">
        <h3 id="shop-pay-qr" tabindex="-1"><x-back-office-icon name="qr" /> QR รับเงิน</h3>
        <p>ใช้ QR จากบัญชีร้านที่ให้ลูกค้ากรอกยอดตามบิลได้ พนักงานเปิดให้สแกนจากหน้าคิดเงินหลังร้าน</p>
    </header>

    @if (session('shop_qr_status'))
        <p class="workspace-feedback" role="status" tabindex="-1" data-shop-pay-focus>{{ session('shop_qr_status') }}</p>
    @endif
    @error('qr_image', 'shopQr')
        <div class="workspace-feedback workspace-feedback--error shop-pay-errors" role="alert"
            aria-labelledby="shop-qr-error-title" tabindex="-1" data-shop-pay-focus>
            <h4 id="shop-qr-error-title">ยังไม่ได้บันทึกรูป QR</h4>
            <a href="#shop-pay-qr_image">{{ $message }}</a>
        </div>
    @enderror

    <div class="shop-pay-current-qr">
        @if ($qrUrl)
            <img src="{{ $qrUrl }}" alt="รูป QR รับเงินสำหรับหน้าคิดเงินหลังร้าน"
                width="160" height="160" referrerpolicy="no-referrer">
            <div>
                <strong>รูปที่ใช้อยู่</strong>
                <p>{{ $settings->overrides_legacy_qr ? 'บันทึกจากหน้าตั้งค่าร้าน' : 'อ่านจากการตั้งค่าระบบเดิม' }}</p>
            </div>
        @else
            <div class="shop-pay-empty">
                <strong>ยังไม่มีรูป QR รับเงิน</strong>
                <p>เลือกรูปเพื่อเพิ่ม QR ในหน้าคิดเงินหลังร้าน</p>
            </div>
        @endif
    </div>

    <form method="post" action="{{ route('back-office.settings.payments.qr.update') }}" enctype="multipart/form-data"
        class="shop-pay-form" data-shop-pay-form="qr" data-settings-draft-label="รูป QR ใหม่">
        @csrf
        @method('PUT')
        <div class="workspace-field">
            <label for="shop-pay-qr_image">{{ $qrUrl ? 'เลือกรูปใหม่' : 'เลือกรูป QR รับเงิน' }}</label>
            <div class="shop-pay-file-picker">
                <input type="file" name="qr_image" id="shop-pay-qr_image" accept="image/png,image/jpeg,image/webp"
                    aria-describedby="shop-pay-qr-hint @error('qr_image', 'shopQr') shop-pay-qr-error @enderror" required
                    data-shop-pay-file @error('qr_image', 'shopQr') aria-invalid="true" @enderror>
                <div class="shop-pay-file-control" aria-hidden="true" data-shop-pay-file-control hidden>
                    <span>เลือกไฟล์</span>
                    <span data-shop-pay-filename>ยังไม่ได้เลือกไฟล์</span>
                </div>
            </div>
            @error('qr_image', 'shopQr')
                <p class="workspace-field__error" id="shop-pay-qr-error">{{ $message }}</p>
            @enderror
            <p class="workspace-field__hint" id="shop-pay-qr-hint">PNG, JPG หรือ WebP ไม่เกิน 2 MB</p>
        </div>
        <div class="shop-pay-draft-qr" data-shop-pay-draft-qr hidden>
            <span data-shop-pay-image="ตัวอย่างรูป QR ใหม่" hidden></span>
            <div>
                <strong>รูปใหม่ที่เลือก</strong>
                <p>{{ $qrUrl ? 'รูปเดิมจะถูกแทนที่เมื่อบันทึกสำเร็จ' : 'รูปจะแสดงในหน้าคิดเงินหลังร้านเมื่อบันทึกสำเร็จ' }}</p>
            </div>
        </div>
        <button class="workspace-button" type="submit">บันทึกรูป QR</button>
    </form>

    @if ($qrUrl)
        <details class="shop-pay-remove">
            <summary>นำรูป QR ออก</summary>
            <form method="post" action="{{ route('back-office.settings.payments.qr.destroy') }}" data-shop-pay-form="remove">
                @csrf
                @method('DELETE')
                <p>หน้าคิดเงินหลังร้านจะหยุดแสดงรูปนี้เมื่อยืนยัน</p>
                <button class="workspace-button workspace-button--secondary" type="submit">ยืนยันนำรูปออก</button>
            </form>
        </details>
    @endif
</section>
