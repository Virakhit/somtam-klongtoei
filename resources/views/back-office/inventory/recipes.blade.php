@extends('back-office.inventory.layout', ['title' => 'สูตรอาหาร'])

@section('inventory-intro')
    <p class="inventory-note">กำหนดวัตถุดิบต่อหนึ่งหน่วยขาย ระบบใช้สูตรล่าสุดเมื่อออเดอร์เข้าสู่สถานะกำลังเตรียม</p>
@endsection

@section('inventory-content')
    <section class="inventory-surface" aria-label="สูตรต่อหนึ่งหน่วยขาย">
        @if ($menuItems->isEmpty())
            <div class="inventory-empty-state">
                <h2>ยังไม่มีเมนูสำหรับกำหนดสูตร</h2>
                <p>เพิ่มรายการในเมนูอาหารก่อน แล้วกลับมากำหนดวัตถุดิบต่อหนึ่งหน่วยขาย</p>
                <a class="inventory-button inventory-button--primary" href="{{ route('back-office.menu.index') }}">ไปที่เมนูอาหาร</a>
            </div>
        @else
            <ul class="inventory-recipe-list">
                @foreach ($menuItems as $menuItem)
                    @php($lineCount = count($menuItem->inventoryRecipe?->lines ?? []))
                    <li class="inventory-catalog-row">
                        <div>
                            <h2>{{ $menuItem->name }}</h2>
                            <div class="inventory-catalog-meta">
                                <span>{{ $lineCount > 0 ? 'วัตถุดิบ '.$lineCount.' ชนิด' : 'ยังไม่มีสูตร' }}</span>
                                @unless ($menuItem->is_available)
                                    <span class="inventory-tag">พักขาย</span>
                                @endunless
                            </div>
                        </div>
                        <a class="inventory-button" href="{{ route('back-office.inventory.recipes.edit', $menuItem) }}"
                            aria-label="{{ $lineCount > 0 ? 'แก้ไขสูตร' : 'กำหนดสูตร' }} {{ $menuItem->name }}">
                            {{ $lineCount > 0 ? 'แก้ไขสูตร' : 'กำหนดสูตร' }}
                        </a>
                    </li>
                @endforeach
            </ul>
            @include('back-office.inventory.pagination', ['records' => $menuItems])
        @endif
    </section>
@endsection
