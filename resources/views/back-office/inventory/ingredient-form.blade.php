@extends('back-office.inventory.layout', ['title' => $ingredient->exists ? 'แก้ไขวัตถุดิบ' : 'เพิ่มวัตถุดิบ'])

@section('inventory-content')
    @php($draft = array_filter(session()->getOldInput(), 'is_scalar'))
    <section class="inventory-panel inventory-editor" aria-labelledby="ingredient-form-title">
        <h2 id="ingredient-form-title">{{ $ingredient->exists ? 'แก้ไขวัตถุดิบ' : 'เพิ่มวัตถุดิบ' }}</h2>
        <form class="inventory-form" method="post" action="{{ $ingredient->exists ? route('back-office.inventory.ingredients.update', $ingredient) : route('back-office.inventory.ingredients.store') }}">
            @csrf
            @if ($ingredient->exists)
                @method('PUT')
            @endif
            <label class="inventory-field">ชื่อวัตถุดิบ
                <input name="name" value="{{ $draft['name'] ?? $ingredient->name }}" maxlength="120" required>
            </label>
            <label class="inventory-field">หน่วยฐาน
                @if ($ingredient->exists)
                    <input value="{{ $ingredient->base_unit }}" readonly aria-describedby="base-unit-hint">
                @else
                    <input name="base_unit" value="{{ $draft['base_unit'] ?? '' }}" maxlength="24" placeholder="เช่น กรัม มล. หรือฟอง" required aria-describedby="base-unit-hint">
                @endif
                <small id="base-unit-hint">ใช้หน่วยเดียวกันในยอดคงเหลือ การรับเข้า และสูตรอาหาร หน่วยฐานกำหนดครั้งเดียวตอนสร้าง</small>
            </label>
            <label class="inventory-field">แจ้งเตือนเมื่อคงเหลือไม่เกิน
                <input name="low_stock_at" value="{{ $draft['low_stock_at'] ?? App\Support\InventoryQuantity::display($ingredient->low_stock_at ?? 0) }}" inputmode="decimal" maxlength="13" required>
            </label>
            <div class="inventory-actions">
                <button class="inventory-button inventory-button--primary" type="submit">บันทึกวัตถุดิบ</button>
                <a class="inventory-button" href="{{ route('back-office.inventory.index') }}">กลับไปวัตถุดิบ</a>
            </div>
        </form>
    </section>
@endsection
