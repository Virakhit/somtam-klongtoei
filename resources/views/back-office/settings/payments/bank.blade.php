@php
    $bankFields = ['bank_name' => 80, 'account_holder' => 120, 'account_number' => 20];
    $bankValues = [];
    $bankErrors = $errors->getBag('shopBank');
    foreach ($bankFields as $field => $max) {
        $value = old('shopBank.'.$field, $settings->{$field});
        $bankValues[$field] = is_string($value) ? $value : '';
    }
    $hasDraft = collect($bankValues)->contains(fn ($value) => trim($value) !== '');
@endphp

<section class="shop-pay-panel" aria-labelledby="shop-pay-bank">
    <header class="shop-pay-section-heading">
        <h3 id="shop-pay-bank" tabindex="-1"><x-back-office-icon name="wallet" /> บัญชีธนาคาร</h3>
        <p>{{ $settings->hasBankAccount() ? 'ตั้งบัญชีรับโอนหลักแล้ว' : 'ยังไม่ได้ตั้งบัญชีรับโอน' }} · ใช้บัญชีหลักได้หนึ่งบัญชี</p>
    </header>

    @if (session('shop_bank_status'))
        <p class="workspace-feedback" role="status" tabindex="-1" data-shop-pay-focus>{{ session('shop_bank_status') }}</p>
    @endif
    @if ($bankErrors->any())
        <div class="workspace-feedback workspace-feedback--error shop-pay-errors" role="alert"
            aria-labelledby="shop-bank-error-title" tabindex="-1" data-shop-pay-focus>
            <h4 id="shop-bank-error-title">ยังไม่ได้บันทึกบัญชีธนาคาร</h4>
            <ul>
                @foreach (array_keys($bankFields) as $field)
                    @error($field, 'shopBank')
                        <li><a href="#shop-pay-{{ $field }}">{{ $message }}</a></li>
                    @enderror
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ route('back-office.settings.payments.bank.update') }}" class="shop-pay-form"
        data-shop-pay-form="bank" data-settings-draft-label="ข้อมูลบัญชี">
        @csrf
        @method('PUT')
        <div class="shop-pay-bank-fields">
            @foreach ($bankFields as $field => $max)
                @php
                    $description = trim(
                        ($field === 'account_number' ? 'shop-pay-number-hint' : '').
                        ($bankErrors->has($field) ? ' shop-pay-'.$field.'-error' : '')
                    );
                @endphp
                <div class="workspace-field">
                    <label for="shop-pay-{{ $field }}">{{ $fieldLabels[$field] }}</label>
                    <input id="shop-pay-{{ $field }}" name="{{ $field }}" type="text" maxlength="{{ $max }}"
                        value="{{ $bankValues[$field] }}" data-shop-pay-saved="{{ $settings->{$field} }}"
                        @if ($field === 'account_number') inputmode="numeric" autocomplete="off" @endif
                        @if ($description) aria-describedby="{{ $description }}" @endif
                        @error($field, 'shopBank') aria-invalid="true" @enderror>
                    @error($field, 'shopBank')
                        <p class="workspace-field__error" id="shop-pay-{{ $field }}-error">{{ $message }}</p>
                    @enderror
                    @if ($field === 'account_number')
                        <p class="workspace-field__hint" id="shop-pay-number-hint">กรอกตัวเลข 6–20 หลักติดกัน รวมเลขศูนย์ด้านหน้า</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="shop-pay-bank-preview">
            <h4>ตัวอย่างบัญชีรับโอน</h4>
            <p class="shop-pay-muted">เมื่อกรอกครบและบันทึกแล้ว พนักงานเปิดข้อมูลได้จากหน้าคิดเงินหลังร้าน</p>
            <p class="shop-pay-muted" data-shop-pay-bank-empty @if ($hasDraft) hidden @endif>กรอกข้อมูลบัญชีเพื่อดูตัวอย่าง</p>
            <dl data-shop-pay-bank-preview @unless ($hasDraft) hidden @endunless>
                @foreach ($bankFields as $field => $max)
                    <div>
                        <dt>{{ $fieldLabels[$field] }}</dt>
                        <dd data-shop-pay-preview="{{ $field }}">{{ $bankValues[$field] === '' ? 'ยังไม่ได้กรอก' : $bankValues[$field] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        @if ($settings->hasBankAccount())
            <p class="shop-pay-muted">หากต้องการนำบัญชีออก ให้ล้างทั้ง 3 ช่องแล้วบันทึก</p>
        @endif
        <button class="workspace-button" type="submit">บันทึกบัญชี</button>
    </form>
</section>
