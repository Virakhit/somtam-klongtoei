@extends('back-office.inventory.layout', ['title' => 'ประวัติการเคลื่อนไหว'])

@section('inventory-content')
    @php
        use App\Enums\InventoryMovementKind;
        use App\Support\InventoryQuantity as Quantity;
    @endphp

    <section class="inventory-panel" aria-labelledby="inventory-history">
        <h2 id="inventory-history">ประวัติการเคลื่อนไหว</h2>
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
            <button type="submit" class="inventory-button">ใช้ตัวกรอง</button>
        </form>
        <div class="inventory-table-scroll" role="region" aria-labelledby="inventory-history" tabindex="0">
            <table class="inventory-table inventory-table--history">
                <thead><tr><th scope="col">เวลาบันทึก</th><th scope="col">วัตถุดิบ</th><th scope="col">ประเภท</th><th scope="col">ก่อนหน้า</th><th scope="col">เปลี่ยนแปลง</th><th scope="col">คงเหลือ</th><th scope="col">ผู้บันทึก / แหล่งอ้างอิง</th></tr></thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="inventory-number"><time datetime="{{ $movement->created_at->toIso8601String() }}">{{ $movement->created_at->timezone('Asia/Bangkok')->format('d/m/Y H:i:s') }}</time></td>
                            <th scope="row">{{ $movement->ingredient_name }} <small>{{ $movement->base_unit }}</small></th>
                            <td>{{ $movement->kind->label() }}</td>
                            <td class="inventory-number">{{ Quantity::display($movement->before) }}</td>
                            <td class="inventory-number @if ($movement->delta < 0) inventory-negative @endif">{{ $movement->delta > 0 ? '+' : '' }}{{ Quantity::display($movement->delta) }}</td>
                            <td class="inventory-number @if ($movement->after < 0) inventory-negative @endif">{{ Quantity::display($movement->after) }}</td>
                            <td class="inventory-movement-notes">
                                <strong>{{ $movement->recorded_by ?? 'ระบบ' }}</strong>
                                @if ($movement->order_id)
                                    <details>
                                        <summary>ออเดอร์ #{{ $movement->order_id }}</summary>
                                        @foreach ($movement->order_usage as $line)
                                            <p>{{ $line['menu_item_name'] }} × {{ $line['ordered_quantity'] }} ใช้ {{ Quantity::display($line['used_quantity']) }} {{ $movement->base_unit }}</p>
                                        @endforeach
                                    </details>
                                @else
                                    <span>{{ $movement->reference ?? 'บันทึกหลังร้าน #'.$movement->id }}</span>
                                @endif
                                @if ($movement->reason)<p>{{ $movement->reason }}</p>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="inventory-empty">ยังไม่มีรายการเคลื่อนไหวตามตัวกรอง</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('back-office.inventory.pagination', ['records' => $movements])
    </section>
@endsection
