@extends('back-office.inventory.layout', ['title' => $kind->label().'สต๊อก'])

@section('inventory-page-title', e($kind->label().' '.$ingredient->name))

@section('inventory-actions')
    <a class="inventory-button" href="{{ route('back-office.inventory.history', ['ingredient' => $ingredient->id]) }}"><x-back-office-icon name="receipt" /> ดูประวัติวัตถุดิบ</a>
@endsection

@section('inventory-content')
    @php
        use App\Enums\InventoryMovementKind as MovementKind;
        use App\Support\InventoryQuantity as Quantity;

        $draft = array_filter(session()->getOldInput(), 'is_scalar');
        $receipt = $kind === MovementKind::Receipt;
        $stale = ! $receipt && ($errors->has('stock_version') || (isset($draft['stock_version']) && (string) $draft['stock_version'] !== (string) $ingredient->stock_version));
        $requestId = $stale || $errors->has('request_id') ? Str::uuid() : ($draft['request_id'] ?? Str::uuid());
        [$prompt, $hint] = match ($kind) {
            MovementKind::Receipt => ['จำนวนที่รับเข้า', 'จำนวนนี้จะเพิ่มจากยอดคงเหลือ รับทศนิยมสูงสุด 4 ตำแหน่ง'],
            MovementKind::Count => ['จำนวนที่นับได้จริง', 'ยอดใหม่จะเท่ากับจำนวนที่นับได้ ใส่ 0 เมื่อนับแล้วไม่เหลือ'],
            MovementKind::Adjustment => ['จำนวนที่จะเพิ่มหรือลด', 'ใส่ 5.5 เพื่อเพิ่ม หรือ -5.5 เพื่อลดจากยอดคงเหลือ'],
        };
        $unit = $ingredient->base_unit;
    @endphp

    <section class="inventory-surface inventory-editor" aria-label="บันทึกสต๊อก {{ $ingredient->name }}">
        <nav class="inventory-operation-nav" aria-label="ประเภทการบันทึกสต๊อก">
            @foreach ([MovementKind::Receipt, MovementKind::Count, MovementKind::Adjustment] as $action)
                <a href="{{ route('back-office.inventory.stock.form', [$ingredient, $action->value]) }}" @if ($kind === $action) aria-current="page" @endif>{{ $action->label() }}</a>
            @endforeach
        </nav>

        @if ($stale && ! $errors->has('stock_version'))
            <p class="inventory-notice inventory-notice--error" role="alert">ยอดคงเหลือเปลี่ยนแล้ว กรุณาตรวจยอดล่าสุดและกรอกจำนวนใหม่</p>
        @endif

        <form class="inventory-form" method="post" action="{{ route('back-office.inventory.stock.store', [$ingredient, $kind->value]) }}"
            data-inventory-review-form data-stock-kind="{{ $kind->value }}" data-stock-current="{{ $ingredient->on_hand }}" data-stock-unit="{{ $unit }}"
            data-stock-name="{{ $ingredient->name }}">
            @csrf
            <input type="hidden" name="request_id" value="{{ $requestId }}">
            @unless ($receipt)
                <input type="hidden" name="stock_version" value="{{ $ingredient->stock_version }}">
            @endunless

            <div class="inventory-draft" data-review-draft>
                <dl class="inventory-balance-strip inventory-balance-strip--preview">
                    <div>
                        <dt>ยอดคงเหลือตอนเปิดฟอร์ม</dt>
                        <dd @class(['inventory-negative' => $ingredient->on_hand < 0])>{{ Quantity::display($ingredient->on_hand) }} <small>{{ $unit }}</small></dd>
                    </div>
                    <div>
                        <dt>เปลี่ยนแปลง</dt>
                        <dd data-stock-preview="change">—</dd>
                    </div>
                    <div>
                        <dt>ยอดหลังบันทึกโดยประมาณ</dt>
                        <dd data-stock-preview="after">—</dd>
                    </div>
                </dl>

                <div class="inventory-field">
                    <label for="inv-quantity">{{ $prompt }} ({{ $unit }})</label>
                    <div class="inventory-input-unit">
                        <input id="inv-quantity" name="quantity" value="{{ $stale ? '' : ($draft['quantity'] ?? '') }}"
                            inputmode="{{ $kind === MovementKind::Adjustment ? 'text' : 'decimal' }}" maxlength="14" required
                            aria-describedby="inv-quantity-hint @error('quantity') inv-quantity-error @enderror" @error('quantity') aria-invalid="true" @enderror>
                        <span aria-hidden="true">{{ $unit }}</span>
                    </div>
                    <small id="inv-quantity-hint">{{ $hint }}</small>
                    @include('back-office.inventory.field-error', ['field' => 'quantity', 'controlId' => 'inv-quantity'])
                </div>
                <div class="inventory-field">
                    <label for="inv-reason">{{ $receipt ? 'หมายเหตุ (ถ้ามี)' : 'เหตุผล' }}</label>
                    <input id="inv-reason" name="reason" value="{{ $draft['reason'] ?? '' }}" maxlength="240" @required(! $receipt)
                        data-review-label="{{ $receipt ? 'หมายเหตุ' : 'เหตุผล' }}" @error('reason') aria-invalid="true" aria-describedby="inv-reason-error" @enderror>
                    @include('back-office.inventory.field-error', ['field' => 'reason', 'controlId' => 'inv-reason'])
                </div>
                <div class="inventory-field">
                    <label for="inv-reference">แหล่งอ้างอิง (ถ้ามี)</label>
                    <input id="inv-reference" name="reference" value="{{ $draft['reference'] ?? '' }}" maxlength="120"
                        placeholder="เช่น เลขใบส่งของ หรือออเดอร์ #123" data-review-label="แหล่งอ้างอิง"
                        @error('reference') aria-invalid="true" aria-describedby="inv-reference-error" @enderror>
                    @include('back-office.inventory.field-error', ['field' => 'reference', 'controlId' => 'inv-reference'])
                </div>

                <div class="inventory-form-actions">
                    <button class="inventory-button inventory-button--primary" type="submit" data-review-trigger="ทวนรายการ">{{ 'บันทึก'.$kind->label() }}</button>
                    <a class="inventory-button" href="{{ route('back-office.inventory.index') }}">กลับไปวัตถุดิบ</a>
                </div>
            </div>
            @include('back-office.inventory.review', [
                'saveLabel' => 'บันทึก'.$kind->label(),
                'reviewMessage' => $receipt ? 'ยอดจริงจะคำนวณจากยอดคงเหลือล่าสุดตอนรับเข้า' : 'หากมีรายการอื่นเปลี่ยนยอดระหว่างนี้ ระบบจะให้ตรวจยอดล่าสุดและกรอกจำนวนใหม่',
            ])
            <p class="inventory-save-progress" role="status" data-save-progress hidden>กำลังบันทึก…</p>
        </form>
    </section>
@endsection
