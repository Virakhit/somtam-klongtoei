@php($canOpenRecipe = isset($ingredients) && auth()->user()->can('update', $item) && Route::has('back-office.inventory.recipes.edit'))
@if ($item->options->isNotEmpty() || $canOpenRecipe)
    <div class="menu-supplement">
        @if ($item->options->isNotEmpty())
            <details class="menu-disclosure">
                <summary aria-label="ตัวเลือกของ {{ $item->name }}">ตัวเลือก {{ $item->options->count() }} รายการ</summary>
                <div class="menu-option-list">
                    @foreach ([App\Models\MenuOption::ADDON => 'ตัวเลือกเพิ่มเติม', App\Models\MenuOption::SPICE => 'ระดับความเผ็ด'] as $type => $label)
                        @php($options = $item->options->where('type', $type))
                        @if ($options->isNotEmpty())
                            <div>
                                <h3>{{ $label }}</h3>
                                <ul>
                                    @foreach ($options as $option)
                                        <li>{{ $option->name }}@if ($option->price_delta_satang > 0) <span>+{{ number_format($option->price_delta_satang / 100, 2) }} บาท</span>@endif</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            </details>
        @endif
        @if ($canOpenRecipe)
            @php($ingredientCount = count($item->inventoryRecipe?->lines ?? []))
            <a class="menu-recipe-link" href="{{ route('back-office.inventory.recipes.edit', $item) }}"
                aria-label="สูตรวัตถุดิบ {{ $item->name }}">{{ $ingredientCount ? 'สูตรใช้วัตถุดิบ '.$ingredientCount.' ชนิด' : 'กำหนดสูตรวัตถุดิบ' }}</a>
        @endif
    </div>
@endif
