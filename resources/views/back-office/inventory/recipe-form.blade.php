@extends('back-office.inventory.layout', ['title' => 'กำหนดสูตรอาหาร'])

@section('inventory-head')
    <script src="{{ asset('js/back-office-inventory-recipe.js') }}" defer></script>
@endsection

@section('inventory-content')
    @php
        use App\Support\InventoryQuantity as Quantity;

        $recipeId = $recipe?->id ?? 0;
        $stale = $errors->has('recipe_version') || (old('recipe_version') !== null && (string) old('recipe_version') !== (string) $recipeId);
        $savedLines = collect($recipe?->lines ?? [])->map(fn (array $line) => [
            'ingredient_id' => $line['ingredient_id'],
            'quantity' => Quantity::display($line['quantity']),
        ])->all();
        $lines = $stale ? $savedLines : old('lines', $savedLines);
        $lines = is_array($lines) && $lines !== [] ? array_values(array_filter($lines, 'is_array')) : [[]];
    @endphp

    <section class="inventory-panel inventory-editor" aria-labelledby="recipe-form-title">
        <h2 id="recipe-form-title">{{ $menuItem->name }}</h2>
        <p class="inventory-note">กรอกปริมาณวัตถุดิบต่อหนึ่งหน่วยขายตามหน่วยที่แสดง เช่น มะละกอ 150.5 กรัมต่อตำไทยหนึ่งจาน</p>
        @if ($stale && ! $errors->has('recipe_version'))
            <p class="inventory-notice inventory-notice--error" role="alert">สูตรเปลี่ยนแล้ว กรุณาตรวจสูตรล่าสุดก่อนแก้ไข</p>
        @endif

        @if ($ingredients->isEmpty())
            <div class="inventory-actions">
                <a class="inventory-button inventory-button--primary" href="{{ route('back-office.inventory.ingredients.create') }}">เพิ่มวัตถุดิบสำหรับสูตร</a>
                <a class="inventory-button" href="{{ route('back-office.inventory.recipes.index') }}">กลับไปสูตรอาหาร</a>
            </div>
        @else
            <form class="inventory-form" method="post" action="{{ route('back-office.inventory.recipes.update', $menuItem) }}" data-recipe-form>
                @csrf
                @method('PUT')
                <input type="hidden" name="recipe_version" value="{{ $recipeId }}">
                <div class="inventory-recipe-lines" data-recipe-lines>
                    @foreach ($lines as $index => $line)
                        @include('back-office.inventory.recipe-line')
                    @endforeach
                </div>
                <template data-recipe-template>
                    @include('back-office.inventory.recipe-line', ['index' => '__index__', 'line' => []])
                </template>
                <div>
                    <button class="inventory-button" type="button" data-add-ingredient>เพิ่มวัตถุดิบในสูตร</button>
                    @if ($savedLines !== [])
                        <p class="inventory-note">หากต้องการหยุดตัดสต๊อกของเมนูนี้ ให้นำวัตถุดิบออกทุกบรรทัดแล้วบันทึกสูตร</p>
                    @endif
                </div>
                <div class="inventory-actions">
                    <button class="inventory-button inventory-button--primary" type="submit">บันทึกสูตร</button>
                    <a class="inventory-button" href="{{ route('back-office.inventory.recipes.index') }}">กลับไปสูตรอาหาร</a>
                </div>
            </form>
        @endif
    </section>
@endsection
