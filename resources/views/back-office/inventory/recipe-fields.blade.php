@php
    $recipeId = $recipe?->id ?? 0;
    $postedVersion = $restoreInput ? old('recipe_version') : null;
    $stale = $restoreInput && ($errors->has('recipe_version') || ($postedVersion !== null && (string) $postedVersion !== (string) $recipeId));
    $savedLines = collect($recipe?->lines ?? [])->map(fn (array $line) => [
        'ingredient_id' => $line['ingredient_id'],
        'quantity' => App\Support\InventoryQuantity::display($line['quantity']),
    ])->all();
    $lines = $postedVersion !== null && ! $stale ? old('lines', []) : $savedLines;
    $lines = is_array($lines) ? array_values(array_filter($lines, 'is_array')) : [];
@endphp

@if ($stale && ! $errors->has('recipe_version'))
    <p class="inventory-notice inventory-notice--error" role="alert">สูตรเปลี่ยนแล้ว กรุณาตรวจสูตรล่าสุดก่อนแก้ไข</p>
@endif

<div class="inventory-recipe-editor" data-recipe-editor
    data-limit="{{ App\Support\InventoryRecipeInput::MAX_LINES }}" data-next-index="{{ max(1, count($lines)) }}">
    <input type="hidden" name="recipe_version" value="{{ $recipeId }}">
    <div class="inventory-recipe-lines" data-recipe-lines>
        @foreach ($lines ?: [[]] as $index => $line)
            @include('back-office.inventory.recipe-line')
        @endforeach
    </div>
    <template data-recipe-template>
        @include('back-office.inventory.recipe-line', ['index' => '__index__', 'line' => []])
    </template>
    <div>
        <button class="inventory-button" type="button" data-add-ingredient
            @disabled(count($lines) >= App\Support\InventoryRecipeInput::MAX_LINES)>เพิ่มวัตถุดิบในสูตร</button>
        @if ($savedLines !== [])
            <p class="inventory-note">หากต้องการหยุดตัดสต๊อกของเมนูนี้ ให้นำวัตถุดิบออกทุกบรรทัดแล้วบันทึก</p>
        @endif
    </div>
</div>
