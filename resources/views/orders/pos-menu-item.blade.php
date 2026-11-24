@php
    $spice = $item->options->where('type', \App\Models\MenuOption::SPICE);
    $addons = $item->options->where('type', \App\Models\MenuOption::ADDON);
    $hasOptions = $spice->isNotEmpty() || $addons->isNotEmpty();
@endphp

<form class="orders-pos-dish" data-menu-item="{{ $item->id }}" data-base-price="{{ $item->price_satang }}"
    data-category="{{ $item->category ?: 'อื่น ๆ' }}" data-search-text="{{ $item->name }} {{ $item->description }}">
    <div class="orders-pos-dish__lead">
        @if ($imageUrl = $item->imageUrl())
            <img src="{{ $imageUrl }}" alt="" width="56" height="56" loading="lazy" decoding="async">
        @endif
        <div>
            <h3 data-menu-name>{{ $item->name }}</h3>
            @if ($item->description)
                <p class="orders-muted">{{ $item->description }}</p>
            @endif
            <strong class="orders-price">฿{{ number_format($item->price_satang / 100, 2) }}</strong>
        </div>
        @unless ($hasOptions)
            <button class="orders-button orders-button--secondary orders-add" aria-label="เพิ่ม {{ $item->name }}" disabled>
                <x-back-office-icon name="plus" /> <span data-add-label>เพิ่ม</span>
            </button>
        @endunless
    </div>

    @if ($hasOptions)
        <details class="orders-pos-options" data-pos-options>
            <summary aria-label="เลือกตัวเลือก {{ $item->name }}">
                เลือกตัวเลือก <x-back-office-icon name="chevron" />
            </summary>
            <div class="orders-pos-option-fields">
                @if ($spice->isNotEmpty())
                    <label class="orders-field">
                        <span>ความเผ็ด <small>ต้องเลือก</small></span>
                        <select name="spice" required>
                            <option value="">เลือกระดับความเผ็ด</option>
                            @foreach ($spice as $option)
                                <option value="{{ $option->id }}" data-option-name="{{ $option->name }}" data-option-price="{{ $option->price_delta_satang }}">
                                    {{ $option->name }} @if ($option->price_delta_satang) (+฿{{ number_format($option->price_delta_satang / 100, 2) }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if ($addons->isNotEmpty())
                    <fieldset class="orders-pos-addons">
                        <legend>เพิ่มพิเศษ</legend>
                        @foreach ($addons as $option)
                            <label>
                                <input type="checkbox" name="addon" value="{{ $option->id }}" data-option-name="{{ $option->name }}" data-option-price="{{ $option->price_delta_satang }}">
                                <span>{{ $option->name }}</span>
                                @if ($option->price_delta_satang)
                                    <strong>+฿{{ number_format($option->price_delta_satang / 100, 2) }}</strong>
                                @endif
                            </label>
                        @endforeach
                    </fieldset>
                @endif
                <button class="orders-button orders-button--secondary orders-add" disabled><span data-add-label>เพิ่มลงตะกร้า</span></button>
            </div>
        </details>
    @endif
    <p class="orders-pos-line-error" data-menu-feedback role="alert" hidden></p>
</form>
