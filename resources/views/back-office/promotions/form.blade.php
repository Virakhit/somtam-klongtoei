@php
    $editing = $promotion->exists;
    $title = $editing ? 'แก้ไขโปรโมชัน' : 'สร้างโปรโมชัน';
    $fieldValue = static function (string $field, ?string $default = null): string {
        $value = old($field, $default);

        return is_scalar($value) ? (string) $value : '';
    };
    $timezone = \App\Models\Promotion::TIMEZONE;
    $discountType = $fieldValue('discount_type', $promotion->discount_type?->value ?? 'fixed');
@endphp

@extends('back-office.promotions.layout', ['title' => $title])

@section('promotion-content')
    <div class="workspace-heading promotion-heading">
        <div>
            <h1>{{ $title }}</h1>
            <p>เลือกช่วงเวลา ยอดซื้อขั้นต่ำ และรูปแบบส่วนลด</p>
        </div>
        <a class="workspace-control promotion-action" href="{{ route('back-office.promotions.index') }}">กลับไปรายการ</a>
    </div>

    <section class="workspace-panel promotion-form-panel" aria-labelledby="promotion-form-heading">
        <header class="workspace-panel__header">
            <h2 id="promotion-form-heading">รายละเอียดโปรโมชัน</h2>
        </header>

        @if ($errors->any())
            <p class="promotion-error" role="alert">กรุณาตรวจสอบช่องที่ระบุด้านล่าง</p>
        @endif

        <form class="promotion-form" method="post"
            action="{{ $editing ? route('back-office.promotions.update', $promotion) : route('back-office.promotions.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="promotion-field promotion-field--wide">
                <label for="promotion-name">ชื่อโปรโมชัน</label>
                <input id="promotion-name" name="name" value="{{ $fieldValue('name', $promotion->name) }}" required maxlength="120"
                    @error('name') aria-invalid="true" aria-describedby="error-name" @enderror>
                @error('name') <p class="promotion-error" id="error-name">{{ $message }}</p> @enderror
            </div>

            <div class="promotion-field">
                <label for="starts-at">เริ่มใช้ (เวลาไทย)</label>
                <input id="starts-at" type="datetime-local" name="starts_at" required
                    value="{{ $fieldValue('starts_at', $promotion->starts_at?->tz($timezone)->format('Y-m-d\TH:i')) }}"
                    @error('starts_at') aria-invalid="true" aria-describedby="error-starts-at" @enderror>
                @error('starts_at') <p class="promotion-error" id="error-starts-at">{{ $message }}</p> @enderror
            </div>

            <div class="promotion-field">
                <label for="ends-at">สิ้นสุด (เวลาไทย)</label>
                <input id="ends-at" type="datetime-local" name="ends_at" required
                    value="{{ $fieldValue('ends_at', $promotion->ends_at?->tz($timezone)->format('Y-m-d\TH:i')) }}"
                    @error('ends_at') aria-invalid="true" aria-describedby="error-ends-at" @enderror>
                @error('ends_at') <p class="promotion-error" id="error-ends-at">{{ $message }}</p> @enderror
            </div>

            <div class="promotion-field">
                <label for="minimum-subtotal">ยอดซื้อขั้นต่ำ (บาท)</label>
                <input id="minimum-subtotal" type="number" inputmode="decimal" name="minimum_subtotal"
                    min="0" max="999999999.99" step="0.01" required
                    value="{{ $fieldValue('minimum_subtotal', number_format($promotion->minimum_subtotal_satang / 100, 2, '.', '')) }}"
                    aria-describedby="minimum-subtotal-hint @error('minimum_subtotal') error-minimum-subtotal @enderror"
                    @error('minimum_subtotal') aria-invalid="true" @enderror>
                <p id="minimum-subtotal-hint" class="promotion-hint">กรอก 0 หากใช้ได้ทุกยอดซื้อ</p>
                @error('minimum_subtotal') <p class="promotion-error" id="error-minimum-subtotal">{{ $message }}</p> @enderror
            </div>

            <div class="promotion-field">
                <label for="discount-type">ประเภทส่วนลด</label>
                <select id="discount-type" name="discount_type" required
                    @error('discount_type') aria-invalid="true" aria-describedby="error-discount-type" @enderror>
                    @foreach (\App\Enums\PromotionDiscountType::cases() as $type)
                        <option value="{{ $type->value }}" @selected($type->value === $discountType)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                @error('discount_type') <p class="promotion-error" id="error-discount-type">{{ $message }}</p> @enderror
            </div>

            <div class="promotion-field">
                <label for="discount-value">ส่วนลด</label>
                <input id="discount-value" type="number" inputmode="decimal" name="discount_value"
                    min="0.01" max="999999999.99" step="0.01" required
                    value="{{ $fieldValue('discount_value', $editing ? number_format($promotion->discount_value / 100, 2, '.', '') : null) }}"
                    aria-describedby="discount-value-hint @error('discount_value') error-discount-value @enderror"
                    @error('discount_value') aria-invalid="true" @enderror>
                <p id="discount-value-hint" class="promotion-hint">กรอกจำนวนบาทหรือเปอร์เซ็นต์ตามประเภทที่เลือก</p>
                @error('discount_value') <p class="promotion-error" id="error-discount-value">{{ $message }}</p> @enderror
            </div>

            <div class="promotion-field--wide promotion-form-footer">
                <button class="workspace-control promotion-action promotion-action--primary" type="submit">
                    {{ $editing ? 'บันทึกการแก้ไข' : 'สร้างโปรโมชัน' }}
                </button>
                @unless ($editing)
                    <span class="promotion-hint">โปรโมชันเริ่มต้นเป็นสถานะปิด เปิดใช้ได้จากหน้ารายการ</span>
                @endunless
            </div>
        </form>
    </section>
@endsection
