@php
    $editing = $promotion->exists;
    $title = $editing ? 'แก้ไขโปรโมชัน' : 'สร้างโปรโมชัน';
    $fieldValue = static function (string $field, ?string $default = null): string {
        $value = old($field, $default);

        return is_scalar($value) ? (string) $value : '';
    };
    $timezone = \App\Models\Promotion::TIMEZONE;
    $now = \Carbon\CarbonImmutable::now('UTC');
    $discountType = $fieldValue('discount_type', $promotion->discount_type?->value ?? 'fixed');
    $fields = [
        'name' => 'promotion-name',
        'discount_type' => 'discount-fixed',
        'discount_value' => 'discount-value',
        'minimum_subtotal' => 'minimum-subtotal',
        'starts_at' => 'starts-at',
        'ends_at' => 'ends-at',
    ];
    $errorCount = count(array_filter(array_keys($fields), fn ($field) => $errors->has($field)));
@endphp

@extends('back-office.promotions.layout', ['title' => $title])

@section('promotion-content')
    <header class="promotion-heading">
        <a class="promotion-action promotion-action--back" href="{{ route('back-office.promotions.index') }}">
            <x-back-office-icon name="arrow-right" /> กลับไปรายการโปรโมชัน
        </a>
        <h1>{{ $title }}</h1>
        @if ($editing)
            <p>{{ $promotion->name }}</p>
        @endif
    </header>

    <div class="promotion-editor">
        <aside class="promotion-activation" aria-labelledby="promotion-activation-heading">
            <div class="promotion-activation__heading">
                <h2 id="promotion-activation-heading">การเปิดใช้</h2>
                @if ($editing)
                    @include('back-office.promotions.status')
                @else
                    <span class="promotion-badge promotion-badge--off">ปิดโปร</span>
                @endif
            </div>
            <p>
                @if ($editing && $promotion->is_active && $promotion->ends_at <= $now)
                    โปรหมดอายุแล้ว แก้ช่วงเวลาและบันทึกเพื่อให้ลูกค้ากลับมาใช้ได้ตามเวลาที่กำหนด
                @elseif ($editing && $promotion->is_active)
                    เมื่อบันทึก ระบบจะใช้เงื่อนไขใหม่กับยอดที่ยังไม่ยืนยันตามช่วงเวลาที่ระบุ
                @elseif ($editing)
                    โปรนี้ยังปิดอยู่ เปิดใช้ได้จากหน้ารายการหลังบันทึก
                @else
                    โปรใหม่จะยังปิดอยู่หลังสร้าง เมื่อตรวจข้อมูลแล้วให้เปิดใช้จากหน้ารายการ
                @endif
            </p>
        </aside>

        <form class="promotion-form" method="post" data-promotion-editor data-promotion-submit
            action="{{ $editing ? route('back-office.promotions.update', $promotion) : route('back-office.promotions.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="promotion-errors" role="region" tabindex="-1" aria-labelledby="promotion-error-title" data-promotion-errors @if ($errorCount === 0) hidden @endif>
                <h2 id="promotion-error-title">ตรวจสอบข้อมูลก่อนบันทึก</h2>
                <ul>
                    @foreach ($fields as $field => $id)
                        @error($field)
                            <li><a href="#{{ $id }}">{{ $message }}</a></li>
                        @enderror
                    @endforeach
                </ul>
            </div>

            <div class="promotion-form-section">
                <div class="promotion-field">
                    <label for="promotion-name">ชื่อโปรโมชัน</label>
                    <input id="promotion-name" name="name" value="{{ $fieldValue('name', $promotion->name) }}" required maxlength="120"
                        aria-describedby="name-hint error-name" @error('name') aria-invalid="true" @enderror>
                    <p id="name-hint" class="promotion-hint">ชื่อนี้จะแสดงให้ลูกค้าเห็นตอนเลือกโปร</p>
                    <p id="error-name" class="promotion-error" @unless ($errors->has('name')) hidden @endunless>{{ $errors->first('name') }}</p>
                </div>
            </div>

            <fieldset class="promotion-form-section">
                <legend>ส่วนลดและยอดซื้อขั้นต่ำ</legend>
                <fieldset class="promotion-types">
                    <legend>ประเภทส่วนลด</legend>
                    <div class="promotion-type-options">
                        @foreach (\App\Enums\PromotionDiscountType::cases() as $type)
                            @php($id = 'discount-'.$type->value)
                            <label class="promotion-type" for="{{ $id }}">
                                <input id="{{ $id }}" name="discount_type" type="radio" value="{{ $type->value }}" required
                                    @checked($type->value === $discountType) aria-describedby="{{ $id }}-hint error-discount-type"
                                    @error('discount_type') aria-invalid="true" @enderror>
                                <span>
                                    <strong>{{ $type->label() }}</strong>
                                    <small id="{{ $id }}-hint">
                                        {{ $type === \App\Enums\PromotionDiscountType::Fixed ? 'ลดเป็นจำนวนบาท' : 'คิดจากยอดก่อนลด' }}
                                    </small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p id="error-discount-type" class="promotion-error" @unless ($errors->has('discount_type')) hidden @endunless>{{ $errors->first('discount_type') }}</p>
                </fieldset>

                <div class="promotion-fields">
                    <div class="promotion-field">
                        <label for="discount-value">ส่วนลด</label>
                        <div class="promotion-input-unit">
                            <input id="discount-value" type="text" inputmode="decimal" name="discount_value" required
                                pattern="[0-9]{1,9}([.][0-9]{1,2})?" maxlength="12"
                                value="{{ $fieldValue('discount_value', $editing ? number_format($promotion->discount_value / 100, 2, '.', '') : null) }}"
                                aria-describedby="discount-value-hint error-discount-value" @error('discount_value') aria-invalid="true" @enderror>
                            <span aria-hidden="true" data-promotion-unit hidden></span>
                        </div>
                        <p id="discount-value-hint" class="promotion-hint">กรอกเป็นบาทหรือเปอร์เซ็นต์ตามประเภทที่เลือก เปอร์เซ็นต์สูงสุด 100%</p>
                        <p id="error-discount-value" class="promotion-error" @unless ($errors->has('discount_value')) hidden @endunless>{{ $errors->first('discount_value') }}</p>
                    </div>

                    <div class="promotion-field">
                        <label for="minimum-subtotal">ยอดซื้อขั้นต่ำ (บาท)</label>
                        <input id="minimum-subtotal" type="text" inputmode="decimal" name="minimum_subtotal" required
                            pattern="[0-9]{1,9}([.][0-9]{1,2})?" maxlength="12"
                            value="{{ $fieldValue('minimum_subtotal', number_format($promotion->minimum_subtotal_satang / 100, 2, '.', '')) }}"
                            aria-describedby="minimum-subtotal-hint error-minimum-subtotal" @error('minimum_subtotal') aria-invalid="true" @enderror>
                        <p id="minimum-subtotal-hint" class="promotion-hint">กรอก 0 ถ้าไม่กำหนดยอดซื้อขั้นต่ำ</p>
                        <p id="error-minimum-subtotal" class="promotion-error" @unless ($errors->has('minimum_subtotal')) hidden @endunless>{{ $errors->first('minimum_subtotal') }}</p>
                    </div>
                </div>
            </fieldset>

            <fieldset class="promotion-form-section">
                <legend>ช่วงเวลาใช้โปรโมชัน</legend>
                <p id="promotion-period-hint" class="promotion-hint">ใช้เวลาไทย เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่มใช้</p>
                <div class="promotion-fields">
                    <div class="promotion-field">
                        <label for="starts-at">วันและเวลาเริ่มใช้</label>
                        <input id="starts-at" type="datetime-local" name="starts_at" required
                            value="{{ $fieldValue('starts_at', $promotion->starts_at?->tz($timezone)->format('Y-m-d\TH:i')) }}"
                            aria-describedby="promotion-period-hint error-starts-at" @error('starts_at') aria-invalid="true" @enderror>
                        <p id="error-starts-at" class="promotion-error" @unless ($errors->has('starts_at')) hidden @endunless>{{ $errors->first('starts_at') }}</p>
                    </div>
                    <div class="promotion-field">
                        <label for="ends-at">วันและเวลาสิ้นสุด</label>
                        <input id="ends-at" type="datetime-local" name="ends_at" required
                            value="{{ $fieldValue('ends_at', $promotion->ends_at?->tz($timezone)->format('Y-m-d\TH:i')) }}"
                            aria-describedby="promotion-period-hint error-ends-at" @error('ends_at') aria-invalid="true" @enderror>
                        <p id="error-ends-at" class="promotion-error" @unless ($errors->has('ends_at')) hidden @endunless>{{ $errors->first('ends_at') }}</p>
                    </div>
                </div>
            </fieldset>

            <footer class="promotion-form-footer">
                <button class="promotion-action promotion-action--primary" type="submit" data-pending-label="กำลังบันทึก…">
                    {{ $editing ? 'บันทึกการแก้ไข' : 'สร้างโปรโมชัน' }}
                </button>
                <a class="promotion-action promotion-action--secondary" href="{{ route('back-office.promotions.index') }}">ยกเลิก</a>
            </footer>
        </form>
    </div>
@endsection
