@extends('back-office.inventory.layout', ['title' => 'บันทึกสต๊อก'])

@section('inventory-content')
    @php
        use App\Enums\InventoryMovementKind as MovementKind;
        use App\Support\InventoryQuantity as Quantity;

        $draft = array_filter(session()->getOldInput(), 'is_scalar');
        $receipt = $kind === MovementKind::Receipt;
        $stale = ! $receipt && ($errors->has('stock_version') || (isset($draft['stock_version']) && (string) $draft['stock_version'] !== (string) $ingredient->stock_version));
        $requestId = $stale || $errors->has('request_id') ? Str::uuid() : ($draft['request_id'] ?? Str::uuid());
        $prompt = match ($kind) {
            MovementKind::Receipt => 'จำนวนที่รับเข้า',
            MovementKind::Count => 'จำนวนที่นับได้จริง',
            MovementKind::Adjustment => 'จำนวนที่จะเพิ่มหรือลด',
        };
    @endphp

    <section class="inventory-panel inventory-editor" aria-labelledby="stock-form-title">
        <h2 id="stock-form-title">{{ $ingredient->name }}</h2>
        <p class="inventory-current">ยอดคงเหลือ <strong class="inventory-number @if ($ingredient->on_hand < 0) inventory-negative @endif">{{ Quantity::display($ingredient->on_hand) }} {{ $ingredient->base_unit }}</strong></p>
        @if ($stale && ! $errors->has('stock_version'))
            <p class="inventory-notice inventory-notice--error" role="alert">ยอดคงเหลือเปลี่ยนแล้ว กรุณาตรวจยอดล่าสุดและกรอกจำนวนใหม่</p>
        @endif

        <nav class="inventory-tabs inventory-tabs--inline" aria-label="ประเภทการบันทึกสต๊อก">
            @foreach ([MovementKind::Receipt, MovementKind::Count, MovementKind::Adjustment] as $action)
                <a href="{{ route('back-office.inventory.stock.form', [$ingredient, $action->value]) }}" @if ($kind === $action) aria-current="page" @endif>{{ $action->label() }}</a>
            @endforeach
        </nav>

        <form class="inventory-form" method="post" action="{{ route('back-office.inventory.stock.store', [$ingredient, $kind->value]) }}">
            @csrf
            <input type="hidden" name="request_id" value="{{ $requestId }}">
            @unless ($receipt)
                <input type="hidden" name="stock_version" value="{{ $ingredient->stock_version }}">
            @endunless
            <label class="inventory-field">{{ $prompt }} ({{ $ingredient->base_unit }})
                <input name="quantity" value="{{ $stale ? '' : ($draft['quantity'] ?? '') }}" inputmode="decimal" maxlength="14" required aria-describedby="quantity-hint">
                <small id="quantity-hint">@if ($kind === MovementKind::Adjustment) ใส่ 5.5 เพื่อเพิ่ม หรือ -5.5 เพื่อลดจากยอดคงเหลือ @elseif ($kind === MovementKind::Count) ยอดคงเหลือจะเท่ากับจำนวนที่นับได้ @else กรอกจำนวนตามหน่วยฐาน รองรับทศนิยมสูงสุด 4 ตำแหน่ง @endif</small>
            </label>
            <label class="inventory-field">{{ $receipt ? 'หมายเหตุ (ถ้ามี)' : 'เหตุผล' }}
                <input name="reason" value="{{ $draft['reason'] ?? '' }}" maxlength="240" @required(! $receipt)>
            </label>
            <label class="inventory-field">แหล่งอ้างอิง (ถ้ามี)
                <input name="reference" value="{{ $draft['reference'] ?? '' }}" maxlength="120" placeholder="เช่น เลขใบส่งของ หรือออเดอร์ #123">
            </label>
            <div class="inventory-actions">
                <button class="inventory-button inventory-button--primary" type="submit">บันทึก{{ $kind->label() }}</button>
                <a class="inventory-button" href="{{ route('back-office.inventory.index') }}">กลับไปวัตถุดิบ</a>
            </div>
        </form>
    </section>
@endsection
