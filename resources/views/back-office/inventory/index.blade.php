@extends('back-office.inventory.layout', ['title' => 'สต๊อกวัตถุดิบ'])

@section('inventory-page-title', 'สต๊อกวัตถุดิบและสูตรอาหาร')

@section('inventory-actions')
    <a class="inventory-button inventory-button--primary" href="{{ route('back-office.inventory.ingredients.create') }}"><x-back-office-icon name="plus" /> เพิ่มวัตถุดิบ</a>
@endsection

@section('inventory-content')
    @php
        use App\Enums\InventoryMovementKind as MovementKind;
        use App\Support\InventoryQuantity as Quantity;
    @endphp

    <section class="inventory-surface" aria-labelledby="stock-list">
        <div class="inventory-surface-heading">
            <h2 id="stock-list">ยอดคงเหลือ</h2>
            <nav class="inventory-filters" aria-label="กรองตามยอดคงเหลือ">
                @foreach (['all' => 'ทั้งหมด', 'low' => 'ใกล้หมด / หมด', 'short' => 'ขาดสต๊อก'] as $key => $label)
                    <a href="{{ route('back-office.inventory.index', $key === 'all' ? [] : ['stock' => $key]) }}"
                        class="inventory-filter inventory-filter--{{ $key }}" @if (($filter ?? 'all') === $key) aria-current="true" @endif>
                        {{ $label }}
                        <strong @class(['inventory-filter-count--attention' => $counts[$key] > 0])>{{ number_format($counts[$key]) }}</strong>
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($counts['short'] > 0 && $filter !== 'low')
            <p class="inventory-stock-note"><strong>ขาดสต๊อก {{ $counts['short'] }} รายการ</strong> ยอดติดลบคือยอดที่ขาด ตรวจของจริงก่อนปรับยอด ครัวยังทำออเดอร์ต่อได้</p>
        @endif

        @if ($ingredients->isEmpty())
            <div class="inventory-empty-state">
                <h3>{{ $filter ? 'ไม่มีวัตถุดิบในกลุ่มนี้' : 'ยังไม่มีวัตถุดิบ' }}</h3>
                @if ($filter)
                    <a class="inventory-button" href="{{ route('back-office.inventory.index') }}">ดูวัตถุดิบทั้งหมด</a>
                @else
                    <p>เพิ่มวัตถุดิบและหน่วยฐานเพื่อเริ่มบันทึกยอดรับเข้าและกำหนดสูตรอาหาร</p>
                @endif
            </div>
        @else
            <ul class="inventory-stock-list">
                @foreach ($ingredients as $ingredient)
                    <li class="inventory-stock-row">
                        <div class="inventory-stock-item">
                            <h3>{{ $ingredient->name }}</h3>
                            @if ($ingredient->on_hand < 0)
                                <span class="inventory-tag inventory-tag--short">ขาดสต๊อก</span>
                            @elseif ($ingredient->on_hand <= $ingredient->low_stock_at)
                                <span class="inventory-tag inventory-tag--low">{{ $ingredient->on_hand === 0 ? 'หมด' : 'ใกล้หมด' }}</span>
                            @else
                                <span class="inventory-tag">ปกติ</span>
                            @endif
                        </div>
                        <dl class="inventory-stock-values">
                            <div>
                                <dt>คงเหลือ</dt>
                                <dd class="inventory-stock-balance @if ($ingredient->on_hand < 0) inventory-negative @endif">{{ Quantity::display($ingredient->on_hand) }} <small>{{ $ingredient->base_unit }}</small></dd>
                            </div>
                            <div>
                                <dt>แจ้งเตือนที่</dt>
                                <dd>{{ Quantity::display($ingredient->low_stock_at) }} <small>{{ $ingredient->base_unit }}</small></dd>
                            </div>
                        </dl>
                        <div class="inventory-row-actions">
                            <div class="inventory-action-group" role="group" aria-label="ทำรายการ {{ $ingredient->name }}">
                                @foreach ([MovementKind::Receipt, MovementKind::Count, MovementKind::Adjustment] as $action)
                                    <a class="inventory-button" href="{{ route('back-office.inventory.stock.form', [$ingredient, $action->value]) }}" aria-label="{{ $action->label() }} {{ $ingredient->name }}">{{ $action->label() }}</a>
                                @endforeach
                            </div>
                            <div class="inventory-trail-links">
                                <a href="{{ route('back-office.inventory.history', ['ingredient' => $ingredient->id]) }}" aria-label="ประวัติ {{ $ingredient->name }}">ประวัติ</a>
                                <a href="{{ route('back-office.inventory.ingredients.edit', $ingredient) }}" aria-label="แก้ไขวัตถุดิบ {{ $ingredient->name }}">แก้ไขวัตถุดิบ</a>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @include('back-office.inventory.pagination', ['records' => $ingredients])
        @endif
    </section>
@endsection
