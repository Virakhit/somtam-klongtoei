@php
    $ingredientValue = is_scalar($line['ingredient_id'] ?? null) ? (string) $line['ingredient_id'] : '';
    $startingUnit = '';
    $ingredientKey = 'lines.'.$index.'.ingredient_id';
    $quantityKey = 'lines.'.$index.'.quantity';
    $ingredientControl = 'inv-line-'.$index.'-ingredient_id';
    $quantityControl = 'inv-line-'.$index.'-quantity';
@endphp
<div class="inventory-recipe-line" data-recipe-line>
    @if ($inventoryEditor)
        <div class="inventory-field">
            <label for="{{ $ingredientControl }}">วัตถุดิบ</label>
    @else
        <label class="inventory-field">วัตถุดิบ
    @endif
        <select name="lines[{{ $index }}][ingredient_id]"
            @if ($inventoryEditor)
                id="{{ $ingredientControl }}" data-recipe-ingredient
                @error($ingredientKey) aria-invalid="true" aria-describedby="{{ $ingredientControl }}-error" @enderror
            @endif>
            <option value="">เลือกวัตถุดิบ</option>
            @foreach ($ingredients as $ingredient)
                @php
                    $selected = $ingredientValue === (string) $ingredient->id;
                    if ($selected) {
                        $startingUnit = $ingredient->base_unit;
                    }
                @endphp
                <option value="{{ $ingredient->id }}" @selected($selected)
                    @if ($inventoryEditor) data-unit="{{ $ingredient->base_unit }}" data-ingredient-name="{{ $ingredient->name }}" @endif>{{ $ingredient->name }} ({{ $ingredient->base_unit }})</option>
            @endforeach
        </select>
    @if ($inventoryEditor)
            @include('back-office.inventory.field-error', ['field' => $ingredientKey, 'controlId' => $ingredientControl])
        </div>
        <div class="inventory-field">
            <label for="{{ $quantityControl }}">ปริมาณต่อหน่วยขาย<span data-recipe-label-unit>{{ $startingUnit ? ' ('.$startingUnit.')' : '' }}</span></label>
            <div class="inventory-input-unit">
                <input id="{{ $quantityControl }}" name="lines[{{ $index }}][quantity]" value="{{ is_scalar($line['quantity'] ?? null) ? $line['quantity'] : '' }}"
                    inputmode="decimal" maxlength="13" data-recipe-quantity
                    @error($quantityKey) aria-invalid="true" aria-describedby="{{ $quantityControl }}-error" @enderror>
                <span aria-hidden="true" data-recipe-unit>{{ $startingUnit }}</span>
            </div>
            @include('back-office.inventory.field-error', ['field' => $quantityKey, 'controlId' => $quantityControl])
        </div>
    @else
        </label>
        <label class="inventory-field">ปริมาณต่อหน่วยขาย
            <input name="lines[{{ $index }}][quantity]" value="{{ is_scalar($line['quantity'] ?? null) ? $line['quantity'] : '' }}" inputmode="decimal" maxlength="13" placeholder="0.0000">
        </label>
    @endif
    <button class="inventory-button inventory-button--remove" type="button" data-remove-ingredient>นำออก</button>
</div>
