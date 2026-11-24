@php
    $inventoryEditor = $inventoryEditor ?? false;
    $recipeId = $recipe?->id ?? 0;
    $postedVersion = $restoreInput ? old('recipe_version') : null;
    $stale = $restoreInput && ($errors->has('recipe_version')
        || ($postedVersion !== null && (! is_scalar($postedVersion) || (string) $postedVersion !== (string) $recipeId)));
    $savedLines = collect($recipe?->lines ?? [])->map(fn (array $line) => [
        'ingredient_id' => $line['ingredient_id'],
        'quantity' => App\Support\InventoryQuantity::display($line['quantity']),
    ])->all();
    $lines = $postedVersion !== null && ! $stale ? old('lines', []) : $savedLines;
    $lines = is_array($lines) ? array_filter($lines, 'is_array') : [];
    if (! $inventoryEditor) {
        $lines = array_values($lines);
    } else {
        $lines = array_filter($lines, fn ($index) => is_int($index) && $index >= 0 && $index < 1000000, ARRAY_FILTER_USE_KEY);
    }
    $nextIndex = $lines === [] ? 1 : max(array_keys($lines)) + 1;
@endphp

@if ($stale && ! $errors->has('recipe_version'))
    <p class="inventory-notice inventory-notice--error" role="alert">สูตรเปลี่ยนแล้ว กรุณาตรวจสูตรล่าสุดก่อนแก้ไข</p>
@endif

<div class="inventory-recipe-editor" data-recipe-editor
    data-limit="{{ App\Support\InventoryRecipeInput::MAX_LINES }}" data-next-index="{{ $nextIndex }}">
    <input type="hidden" name="recipe_version" value="{{ $recipeId }}">
    @if ($inventoryEditor)
        <h2 class="inventory-recipe-heading">วัตถุดิบต่อหนึ่งหน่วยขาย</h2>
    @endif
    <div class="inventory-recipe-lines" data-recipe-lines>
        @foreach ($lines ?: [[]] as $index => $line)
            @include('back-office.inventory.recipe-line')
        @endforeach
    </div>
    <template data-recipe-template>
        @include('back-office.inventory.recipe-line', ['index' => '__index__', 'line' => []])
    </template>
    <div class="inventory-recipe-controls">
        <button class="inventory-button" type="button" data-add-ingredient
            @disabled(count($lines) >= App\Support\InventoryRecipeInput::MAX_LINES)>@if ($inventoryEditor)<x-back-office-icon name="plus" />@endif เพิ่มวัตถุดิบในสูตร</button>
        @if ($savedLines !== [])
            <p class="inventory-note">หากต้องการหยุดตัดสต๊อกของเมนูนี้ ให้นำวัตถุดิบออกทุกบรรทัดแล้วบันทึก</p>
        @endif
        @if ($inventoryEditor)
            <p class="inventory-note" data-recipe-limit @if (count($lines) < App\Support\InventoryRecipeInput::MAX_LINES) hidden @endif>หนึ่งสูตรใส่วัตถุดิบได้สูงสุด {{ App\Support\InventoryRecipeInput::MAX_LINES }} รายการ</p>
            <p class="inventory-screen-reader" role="status" data-recipe-announcement></p>
        @endif
    </div>
</div>
