@extends('back-office.inventory.layout', ['title' => 'ประวัติการเคลื่อนไหว'])

@section('inventory-content')
    @php
        use App\Enums\InventoryMovementKind;
        use App\Support\InventoryQuantity as Quantity;
    @endphp

    <section class="inventory-surface" aria-label="รายการเคลื่อนไหว">
        <form class="inventory-history-controls" method="get" action="{{ route('back-office.inventory.history') }}">
            <label class="inventory-field">วัตถุดิบ
                <select name="ingredient">
                    <option value="">ทั้งหมด</option>
                    @foreach ($ingredients as $ingredient)
                        <option value="{{ $ingredient->id }}" @selected((string) $ingredientId === (string) $ingredient->id)>{{ $ingredient->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="inventory-field">ประเภท
                <select name="kind">
                    <option value="">ทั้งหมด</option>
                    @foreach (InventoryMovementKind::cases() as $movementKind)
                        <option value="{{ $movementKind->value }}" @selected($kind === $movementKind->value)>{{ $movementKind->label() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="inventory-filter-actions">
                <button type="submit" class="inventory-button">ใช้ตัวกรอง</button>
                @if ($ingredientId || $kind)
                    <a class="inventory-link" href="{{ route('back-office.inventory.history') }}">ล้างตัวกรอง</a>
                @endif
            </div>
        </form>

        @if ($movements->isEmpty())
            <div class="inventory-empty-state">
                <h2>{{ $ingredientId || $kind ? 'ไม่พบรายการตามตัวกรอง' : 'ยังไม่มีประวัติการเคลื่อนไหว' }}</h2>
                <p>{{ $ingredientId || $kind ? 'ลองเลือกวัตถุดิบหรือประเภทอื่น' : 'เมื่อทำรายการสต๊อกหรือเริ่มเตรียมออเดอร์ที่มีสูตร ยอดที่เปลี่ยนจะแสดงที่นี่' }}</p>
                @if (! $ingredientId && ! $kind)
                    <a class="inventory-button" href="{{ route('back-office.inventory.index') }}">ไปที่วัตถุดิบ</a>
                @endif
            </div>
        @else
            <ul class="inventory-ledger">
                @foreach ($movements as $movement)
                    <li class="inventory-ledger-row">
                        <div class="inventory-ledger-item">
                            <h2>{{ $movement->ingredient_name }}</h2>
                            <span>{{ $movement->kind->label() }}</span>
                            <time datetime="{{ $movement->created_at->toIso8601String() }}">{{ $movement->created_at->timezone('Asia/Bangkok')->format('d/m/Y H:i:s') }}</time>
                        </div>
                        <dl class="inventory-balance-strip">
                            <div><dt>ก่อนหน้า</dt><dd>{{ Quantity::display($movement->before) }} <small>{{ $movement->base_unit }}</small></dd></div>
                            <div><dt>เปลี่ยนแปลง</dt><dd @class(['inventory-negative' => $movement->delta < 0])>{{ $movement->delta > 0 ? '+' : '' }}{{ Quantity::display($movement->delta) }} <small>{{ $movement->base_unit }}</small></dd></div>
                            <div><dt>คงเหลือ</dt><dd @class(['inventory-negative' => $movement->after < 0])>{{ Quantity::display($movement->after) }} <small>{{ $movement->base_unit }}</small></dd></div>
                        </dl>
                        <dl class="inventory-ledger-meta">
                            <div><dt>ผู้บันทึก</dt><dd>{{ $movement->recorded_by ?? 'ระบบ' }}</dd></div>
                            @if ($movement->reason)
                                <div><dt>{{ $movement->kind === InventoryMovementKind::Receipt ? 'หมายเหตุ' : 'เหตุผล' }}</dt><dd>{{ $movement->reason }}</dd></div>
                            @endif
                            <div>
                                <dt>อ้างอิง</dt>
                                <dd>
                                    @if ($movement->order_id)
                                        <details>
                                            <summary>ออเดอร์ #{{ $movement->order_id }}</summary>
                                            <ul>
                                                @foreach ($movement->order_usage as $line)
                                                    <li>{{ $line['menu_item_name'] }} × {{ $line['ordered_quantity'] }} ใช้ {{ Quantity::display($line['used_quantity']) }} {{ $movement->base_unit }}</li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @else
                                        {{ $movement->reference ?? 'บันทึกหลังร้าน #'.$movement->id }}
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </li>
                @endforeach
            </ul>
            @include('back-office.inventory.pagination', ['records' => $movements])
        @endif
    </section>
@endsection
