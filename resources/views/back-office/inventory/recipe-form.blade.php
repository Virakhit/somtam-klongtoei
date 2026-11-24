@extends('back-office.inventory.layout', ['title' => 'กำหนดสูตรอาหาร'])

@section('inventory-page-title', e('สูตร '.$menuItem->name))

@section('inventory-intro')
    <p class="inventory-note">กรอกปริมาณตามหน่วยฐานต่อหนึ่งหน่วยขาย เช่น มะละกอ 150.5 กรัมต่อหนึ่งจาน</p>
@endsection

@section('inventory-actions')
    @can('update', $menuItem)
        <a class="inventory-button" href="{{ route('back-office.menu.edit', $menuItem) }}">แก้ไขข้อมูลเมนู</a>
    @endcan
@endsection

@section('inventory-content')
    @if ($ingredients->isEmpty())
        <section class="inventory-surface inventory-editor inventory-empty-state">
            <h2>เพิ่มวัตถุดิบก่อนกำหนดสูตร</h2>
            <p>สูตรใช้ชื่อและหน่วยฐานของวัตถุดิบที่บันทึกในสต๊อก</p>
            <div class="inventory-form-actions">
                <a class="inventory-button inventory-button--primary" href="{{ route('back-office.inventory.ingredients.create') }}">เพิ่มวัตถุดิบสำหรับสูตร</a>
                <a class="inventory-button" href="{{ route('back-office.inventory.recipes.index') }}">กลับไปสูตรอาหาร</a>
            </div>
        </section>
    @else
        <form class="inventory-surface inventory-editor inventory-form" method="post" data-inventory-review-form data-stock-recipe
            action="{{ route('back-office.inventory.recipes.update', $menuItem) }}">
            @csrf
            @method('PUT')
            <div class="inventory-draft" data-review-draft>
                @include('back-office.inventory.recipe-fields', ['restoreInput' => true, 'inventoryEditor' => true])
                <div class="inventory-form-actions">
                    <button class="inventory-button inventory-button--primary" type="submit" data-review-trigger="ทวนสูตร">บันทึกสูตร</button>
                    <a class="inventory-button" href="{{ route('back-office.inventory.recipes.index') }}">กลับไปสูตรอาหาร</a>
                </div>
            </div>
            @include('back-office.inventory.review', [
                'saveLabel' => 'บันทึกสูตร',
                'reviewMessage' => 'การแก้สูตรมีผลกับออเดอร์เมื่อเข้าสู่สถานะกำลังเตรียม ยอดที่ตัดไปแล้วคงเดิม',
            ])
            <p class="inventory-save-progress" role="status" data-save-progress hidden>กำลังบันทึก…</p>
        </form>
    @endif
@endsection
