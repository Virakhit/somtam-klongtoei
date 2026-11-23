@extends('back-office.inventory.layout', ['title' => 'สต๊อกวัตถุดิบ'])

@section('inventory-actions')
    <a class="inventory-button inventory-button--primary" href="{{ route('back-office.inventory.ingredients.create') }}">เพิ่มวัตถุดิบ</a>
@endsection

@section('inventory-content')
    @php use App\Support\InventoryQuantity as Quantity; @endphp

    <nav class="inventory-stock-filters" aria-label="กรองตามยอดคงเหลือ">
        <a href="{{ route('back-office.inventory.index') }}" @if ($filter === null) aria-current="true" @endif>
            <span>วัตถุดิบทั้งหมด</span><strong>{{ number_format($counts['all']) }}</strong>
        </a>
        <a class="inventory-stock-filters__low" href="{{ route('back-office.inventory.index', ['stock' => 'low']) }}" @if ($filter === 'low') aria-current="true" @endif>
            <span>ใกล้หมดหรือหมด</span><strong>{{ number_format($counts['low']) }}</strong>
        </a>
        <a class="inventory-stock-filters__short" href="{{ route('back-office.inventory.index', ['stock' => 'short']) }}" @if ($filter === 'short') aria-current="true" @endif>
            <span>ขาดสต๊อก</span><strong>{{ number_format($counts['short']) }}</strong>
        </a>
    </nav>

    @if ($counts['short'] > 0)
        <p class="inventory-notice inventory-notice--error">ยอดติดลบคือจำนวนวัตถุดิบที่ขาดตามระบบ ครัวยังทำออเดอร์ต่อได้ ตรวจของจริงก่อนรับเข้าหรือปรับยอด</p>
    @endif

    <section class="inventory-panel" aria-labelledby="stock-list">
        <h2 id="stock-list">{{ match ($filter) { 'low' => 'วัตถุดิบใกล้หมดหรือหมด', 'short' => 'วัตถุดิบที่ขาดสต๊อก', default => 'ยอดคงเหลือ' } }}</h2>
        <div class="inventory-table-scroll" role="region" aria-labelledby="stock-list" tabindex="0">
            <table class="inventory-table inventory-table--stock" role="table">
                <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">วัตถุดิบ</th><th role="columnheader" scope="col">คงเหลือ</th><th role="columnheader" scope="col">จุดแจ้งเตือน</th><th role="columnheader" scope="col">สถานะ</th><th role="columnheader" scope="col">จัดการ</th></tr></thead>
                <tbody role="rowgroup">
                    @forelse ($ingredients as $ingredient)
                        <tr role="row">
                            <th role="rowheader" scope="row">{{ $ingredient->name }}</th>
                            <td role="cell" class="inventory-stock-amount inventory-number @if ($ingredient->on_hand < 0) inventory-negative @endif">
                                <small aria-hidden="true" class="inventory-mobile-label">คงเหลือ</small>
                                {{ Quantity::display($ingredient->on_hand) }} <small>{{ $ingredient->base_unit }}</small>
                            </td>
                            <td role="cell" class="inventory-stock-threshold inventory-number">
                                <small aria-hidden="true" class="inventory-mobile-label">แจ้งเตือนที่</small>
                                {{ Quantity::display($ingredient->low_stock_at) }} <small>{{ $ingredient->base_unit }}</small>
                            </td>
                            <td role="cell" class="inventory-stock-state">
                                @if ($ingredient->on_hand < 0)
                                    <span class="inventory-tag inventory-tag--short">ขาดสต๊อก</span>
                                @elseif ($ingredient->on_hand <= $ingredient->low_stock_at)
                                    <span class="inventory-tag inventory-tag--low">{{ $ingredient->on_hand === 0 ? 'หมด' : 'ใกล้หมด' }}</span>
                                @else
                                    <span class="inventory-tag">ปกติ</span>
                                @endif
                            </td>
                            <td role="cell" class="inventory-row-actions">
                                <a href="{{ route('back-office.inventory.stock.form', [$ingredient, 'receipt']) }}" aria-label="บันทึกสต๊อก {{ $ingredient->name }}">บันทึกสต๊อก</a>
                                <a href="{{ route('back-office.inventory.history', ['ingredient' => $ingredient->id]) }}" aria-label="ประวัติ {{ $ingredient->name }}">ประวัติ</a>
                                <a href="{{ route('back-office.inventory.ingredients.edit', $ingredient) }}" aria-label="แก้ไข {{ $ingredient->name }}">แก้ไข</a>
                            </td>
                        </tr>
                    @empty
                        <tr role="row"><td role="cell" colspan="5" class="inventory-empty">{{ $filter ? 'ไม่มีวัตถุดิบในกลุ่มนี้' : 'เพิ่มวัตถุดิบเพื่อเริ่มบันทึกสต๊อกและกำหนดสูตรอาหาร' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('back-office.inventory.pagination', ['records' => $ingredients])
    </section>
@endsection
