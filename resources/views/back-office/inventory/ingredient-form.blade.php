@extends('back-office.inventory.layout', ['title' => $ingredient->exists ? 'แก้ไขวัตถุดิบ' : 'เพิ่มวัตถุดิบ'])

@section('inventory-content')
    @php
        use App\Support\InventoryQuantity as Quantity;

        $draft = array_filter(session()->getOldInput(), 'is_scalar');
        $unit = $ingredient->base_unit;
    @endphp

    <form class="inventory-surface inventory-editor inventory-form" method="post" data-inventory-review-form
        action="{{ $ingredient->exists ? route('back-office.inventory.ingredients.update', $ingredient) : route('back-office.inventory.ingredients.store') }}">
        @csrf
        @if ($ingredient->exists)
            @method('PUT')
        @endif

        <div class="inventory-draft" data-review-draft>
            <div class="inventory-field">
                <label for="inv-name">ชื่อวัตถุดิบ</label>
                <input id="inv-name" name="name" value="{{ $draft['name'] ?? $ingredient->name }}" maxlength="120" required
                    data-review-label="ชื่อวัตถุดิบ" @error('name') aria-invalid="true" aria-describedby="inv-name-error" @enderror>
                @include('back-office.inventory.field-error', ['field' => 'name', 'controlId' => 'inv-name'])
            </div>
            <div class="inventory-field">
                <label for="inv-base_unit">หน่วยฐาน</label>
                @if ($ingredient->exists)
                    <input id="inv-base_unit" value="{{ $unit }}" readonly aria-describedby="inv-unit-hint" data-review-label="หน่วยฐาน">
                    <small id="inv-unit-hint">หน่วยนี้ใช้กับยอดสต๊อกและสูตรเดิม กำหนดตั้งแต่สร้างวัตถุดิบ</small>
                @else
                    <input id="inv-base_unit" name="base_unit" value="{{ $draft['base_unit'] ?? '' }}" maxlength="24" required
                        placeholder="เช่น กรัม มล. หรือลูก" data-review-label="หน่วยฐาน"
                        aria-describedby="inv-unit-hint @error('base_unit') inv-base_unit-error @enderror" @error('base_unit') aria-invalid="true" @enderror>
                    <small id="inv-unit-hint">เลือกหน่วยที่ใช้รับเข้า นับสต๊อก และกำหนดสูตร หน่วยฐานกำหนดได้ครั้งเดียว</small>
                @endif
                @include('back-office.inventory.field-error', ['field' => 'base_unit', 'controlId' => 'inv-base_unit'])
            </div>
            <div class="inventory-field">
                <label for="inv-low_stock_at">แจ้งเตือนเมื่อคงเหลือไม่เกิน</label>
                <div class="inventory-input-unit">
                    <input id="inv-low_stock_at" name="low_stock_at" value="{{ $draft['low_stock_at'] ?? Quantity::display($ingredient->low_stock_at ?? 0) }}" inputmode="decimal" maxlength="13" required
                        data-review-label="จุดแจ้งเตือน" data-review-unit="#inv-base_unit"
                        aria-describedby="inv-threshold-hint @error('low_stock_at') inv-low_stock_at-error @enderror" @error('low_stock_at') aria-invalid="true" @enderror>
                    <span aria-hidden="true" data-ingredient-unit>{{ $unit }}</span>
                </div>
                <small id="inv-threshold-hint">กรอกตามหน่วยฐาน เช่น 250 กรัม ใช้ 0 เพื่อเตือนเมื่อของหมด</small>
                @include('back-office.inventory.field-error', ['field' => 'low_stock_at', 'controlId' => 'inv-low_stock_at'])
            </div>

            <div class="inventory-form-actions">
                <button class="inventory-button inventory-button--primary" type="submit" data-review-trigger="ทวนข้อมูล">บันทึกวัตถุดิบ</button>
                <a class="inventory-button" href="{{ route('back-office.inventory.index') }}">กลับไปวัตถุดิบ</a>
            </div>
        </div>
        @include('back-office.inventory.review', [
            'saveLabel' => 'บันทึกวัตถุดิบ',
            'reviewMessage' => $ingredient->exists ? null : 'หน่วยฐานกำหนดได้ครั้งเดียวตอนเพิ่มวัตถุดิบ',
        ])
        <p class="inventory-save-progress" role="status" data-save-progress hidden>กำลังบันทึก…</p>
    </form>
@endsection
