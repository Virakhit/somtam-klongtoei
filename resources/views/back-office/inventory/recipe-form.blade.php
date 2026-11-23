@extends('back-office.inventory.layout', ['title' => 'กำหนดสูตรอาหาร'])

@section('inventory-head')
    <script src="{{ asset('js/back-office-inventory-recipe.js') }}" defer></script>
@endsection

@section('inventory-content')
    <section class="inventory-panel inventory-editor" aria-labelledby="recipe-form-title">
        <h2 id="recipe-form-title">{{ $menuItem->name }}</h2>
        @can('update', $menuItem)
            <a href="{{ route('back-office.menu.edit', $menuItem) }}">แก้ไขข้อมูลเมนู</a>
        @endcan
        <p class="inventory-note">กรอกปริมาณวัตถุดิบต่อหนึ่งหน่วยขายตามหน่วยที่แสดง เช่น มะละกอ 150.5 กรัมต่อตำไทยหนึ่งจาน</p>

        @if ($ingredients->isEmpty())
            <div class="inventory-actions">
                <a class="inventory-button inventory-button--primary" href="{{ route('back-office.inventory.ingredients.create') }}">เพิ่มวัตถุดิบสำหรับสูตร</a>
                <a class="inventory-button" href="{{ route('back-office.inventory.recipes.index') }}">กลับไปสูตรอาหาร</a>
            </div>
        @else
            <form class="inventory-form" method="post" action="{{ route('back-office.inventory.recipes.update', $menuItem) }}">
                @csrf
                @method('PUT')
                @include('back-office.inventory.recipe-fields', ['restoreInput' => true])
                <div class="inventory-actions">
                    <button class="inventory-button inventory-button--primary" type="submit">บันทึกสูตร</button>
                    <a class="inventory-button" href="{{ route('back-office.inventory.recipes.index') }}">กลับไปสูตรอาหาร</a>
                </div>
            </form>
        @endif
    </section>
@endsection
