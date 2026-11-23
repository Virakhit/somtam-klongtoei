<div class="inventory-recipe-line" data-recipe-line>
    <label class="inventory-field">วัตถุดิบ
        <select name="lines[{{ $index }}][ingredient_id]">
            <option value="">เลือกวัตถุดิบ</option>
            @foreach ($ingredients as $ingredient)
                <option value="{{ $ingredient->id }}" @selected(is_scalar($line['ingredient_id'] ?? null) && (string) $line['ingredient_id'] === (string) $ingredient->id)>{{ $ingredient->name }} ({{ $ingredient->base_unit }})</option>
            @endforeach
        </select>
    </label>
    <label class="inventory-field">ปริมาณต่อหน่วยขาย
        <input name="lines[{{ $index }}][quantity]" value="{{ is_scalar($line['quantity'] ?? null) ? $line['quantity'] : '' }}" inputmode="decimal" maxlength="13" placeholder="0.0000">
    </label>
    <button class="inventory-button inventory-button--remove" type="button" data-remove-ingredient>นำออก</button>
</div>
