@extends('back-office.inventory.layout', ['title' => 'สูตรอาหาร'])

@section('inventory-content')
    <section class="inventory-panel" aria-labelledby="recipes-list">
        <h2 id="recipes-list">สูตรต่อหนึ่งหน่วยขาย</h2>
        <p class="inventory-note">ระบบใช้สูตรล่าสุดตอนออเดอร์เข้าสู่สถานะกำลังเตรียม</p>
        <div class="inventory-table-scroll" role="region" aria-labelledby="recipes-list" tabindex="0">
            <table class="inventory-table">
                <thead><tr><th scope="col">เมนูอาหาร</th><th scope="col">สูตร</th><th scope="col">จัดการ</th></tr></thead>
                <tbody>
                    @forelse ($menuItems as $menuItem)
                        @php($lineCount = count($menuItem->inventoryRecipe?->lines ?? []))
                        <tr>
                            <th scope="row">{{ $menuItem->name }} @unless ($menuItem->is_available)<small class="inventory-note">พักขาย</small>@endunless</th>
                            <td>{{ $lineCount > 0 ? 'วัตถุดิบ '.$lineCount.' ชนิด' : 'ยังไม่มีสูตร' }}</td>
                            <td class="inventory-row-actions"><a href="{{ route('back-office.inventory.recipes.edit', $menuItem) }}" aria-label="{{ $lineCount > 0 ? 'แก้ไขสูตร' : 'กำหนดสูตร' }} {{ $menuItem->name }}">{{ $lineCount > 0 ? 'แก้ไขสูตร' : 'กำหนดสูตร' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="inventory-empty">เพิ่มรายการที่ <a href="{{ route('back-office.menu.index') }}">เมนูอาหาร</a> เพื่อเริ่มกำหนดสูตร</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('back-office.inventory.pagination', ['records' => $menuItems])
    </section>
@endsection
