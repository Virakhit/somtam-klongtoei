@php
    $spices = $item->options->where('type', \App\Models\MenuOption::SPICE);
    $addons = $item->options->where('type', \App\Models\MenuOption::ADDON);
    $imageUrl = $item->imageUrl();
    $price = '฿'.number_format($item->price_satang / 100, $item->price_satang % 100 ? 2 : 0);
@endphp

<article class="so-product" data-product="{{ $item->id }}" data-price="{{ $item->price_satang }}"
    data-group="{{ $categoryIndex }}" data-options="{{ $item->options->isNotEmpty() ? 'true' : 'false' }}">
    <button class="so-product-info" type="button" data-details aria-haspopup="dialog">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="" loading="lazy" decoding="async">
        @endif
        <span class="so-product-caption">
            <strong data-name>{{ $item->name }}</strong>
            <span class="so-product-description">{{ $item->description }}</span>
            <span class="so-price">{{ $price }}</span>
        </span>
    </button>
    <div class="so-product-actions">
        <button class="so-quick-button" type="button" data-quick-add aria-label="เพิ่ม {{ $item->name }}"
            @if($item->options->isNotEmpty()) aria-haspopup="dialog" @endif><x-back-office-icon name="plus" /></button>
        @if ($item->options->isEmpty())
            <div class="so-stepper" data-quick-stepper hidden>
                <button type="button" data-quick-quantity="-1" aria-label="ลด {{ $item->name }}">−</button>
                <output data-quick-count aria-label="จำนวน {{ $item->name }}">0</output>
                <button type="button" data-quick-quantity="1" aria-label="เพิ่ม {{ $item->name }}">+</button>
            </div>
        @endif
    </div>
    <template data-product-detail>
        @if ($imageUrl)
            <img class="so-detail-photo" src="{{ $imageUrl }}" alt="" decoding="async">
        @endif
        <div class="so-detail-content">
            <h2 id="so-product-title">{{ $item->name }}</h2>
            <strong class="so-price">{{ $price }}</strong>
            @if ($item->description)
                <p>{{ $item->description }}</p>
            @endif
            @if ($spices->isNotEmpty())
                <fieldset class="so-options">
                    <legend>ระดับความเผ็ด <small>เลือก 1 ระดับ</small></legend>
                    @foreach ($spices as $option)
                        <label>
                            <input type="radio" name="spice" value="{{ $option->id }}" data-option-name="{{ $option->name }}" data-option-price="{{ $option->price_delta_satang }}" required>
                            {{ $option->name }}
                            @if ($option->price_delta_satang)
                                <span>+฿{{ number_format($option->price_delta_satang / 100, 2) }}</span>
                            @endif
                        </label>
                    @endforeach
                </fieldset>
            @endif
            @if ($addons->isNotEmpty())
                <fieldset class="so-options">
                    <legend>เพิ่มพิเศษ <small>เลือกได้หลายรายการ</small></legend>
                    @foreach ($addons as $option)
                        <label>
                            <input type="checkbox" name="addon" value="{{ $option->id }}" data-option-name="{{ $option->name }}" data-option-price="{{ $option->price_delta_satang }}">
                            {{ $option->name }}
                            @if ($option->price_delta_satang)
                                <span>+฿{{ number_format($option->price_delta_satang / 100, 2) }}</span>
                            @endif
                        </label>
                    @endforeach
                </fieldset>
            @endif
        </div>
    </template>
</article>
