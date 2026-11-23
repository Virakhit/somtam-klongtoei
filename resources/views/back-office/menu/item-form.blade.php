@php
    $editing = $menuItem->exists;
    $imageUrl = $menuItem->imageUrl();
    $imageError = $errors->first('image');
    $value = fn ($key, $default = '') => is_scalar($input = old($key, $default)) ? $input : '';
    $optionRows = function ($field, $type) use ($menuItem, $editing) {
        $rows = $editing ? $menuItem->options->where('type', $type)->map(fn ($option) => [
            'id' => $option->id,
            'name' => $option->name,
            'price' => number_format($option->price_delta_satang / 100, 2, '.', ''),
        ])->values()->all() : [];

        // Both groups are submitted together, so absent rows after an error represent an empty group.
        $input = session()->hasOldInput() ? old($field, []) : $rows;

        return is_array($input) ? array_values(array_filter($input, 'is_array')) : [];
    };
@endphp

<form class="menu-form" method="post" enctype="multipart/form-data"
    action="{{ $editing ? route('back-office.menu.update', $menuItem) : route('back-office.menu.store') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif
    @if ($inModal)
        <input type="hidden" name="_menu_modal" value="1">
    @endif

    <section class="menu-card menu-fields" aria-labelledby="menu-details">
        <h2 id="menu-details">ข้อมูลเมนู</h2>
        <label for="menu-name">
            ชื่อเมนู
            <input id="menu-name" name="name" value="{{ $value('name', $menuItem->name) }}" maxlength="120" required
                @if ($inModal && ! $showCreateModal) autofocus @endif
                @error('name') aria-invalid="true" aria-describedby="menu-name-error" @enderror>
            @error('name') <span class="menu-field-error" id="menu-name-error">{{ $message }}</span> @enderror
        </label>
        <label for="menu-category">
            หมวดอาหาร
            <input id="menu-category" name="category" value="{{ $value('category', $menuItem->category) }}" maxlength="60"
                placeholder="เช่น ส้มตำ หรือ จิ้มจุ่ม"
                @error('category') aria-invalid="true" aria-describedby="menu-category-error" @enderror>
            @error('category') <span class="menu-field-error" id="menu-category-error">{{ $message }}</span> @enderror
        </label>
        <label for="menu-description">
            รายละเอียด
            <textarea id="menu-description" name="description" rows="3" maxlength="1000"
                @error('description') aria-invalid="true" aria-describedby="menu-description-error" @enderror>{{ $value('description', $menuItem->description) }}</textarea>
            @error('description') <span class="menu-field-error" id="menu-description-error">{{ $message }}</span> @enderror
        </label>
        <label for="menu-price" class="menu-price-field">
            ราคาขาย (บาท)
            <input id="menu-price" name="price" inputmode="decimal" placeholder="เช่น 65.00" maxlength="8" required
                value="{{ $value('price', $editing ? number_format($menuItem->price_satang / 100, 2, '.', '') : '') }}"
                @error('price') aria-invalid="true" aria-describedby="menu-price-error" @enderror>
            @error('price') <span class="menu-field-error" id="menu-price-error">{{ $message }}</span> @enderror
        </label>
        <div class="menu-image-field" data-menu-image>
            <label for="menu-image">รูปเมนู</label>
            <img class="menu-image-preview" alt="ตัวอย่างรูปเมนู" data-menu-image-preview
                @if ($imageUrl) src="{{ $imageUrl }}" @else hidden @endif>
            <input id="menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                aria-describedby="{{ $imageError ? 'menu-image-hint menu-image-error' : 'menu-image-hint' }}"
                @if ($imageError) aria-invalid="true" @endif>
            <p class="menu-hint" id="menu-image-hint">JPG, PNG หรือ WebP ขนาดไม่เกิน 2 MB</p>
            @if ($imageError)
                <p class="menu-field-error" id="menu-image-error">{{ $imageError }}</p>
            @endif
        </div>
    </section>

    @include('back-office.menu.options', [
        'field' => 'addons',
        'heading' => 'ตัวเลือกเพิ่มเติม',
        'label' => 'ชื่อตัวเลือก',
        'hint' => 'เลือกได้หลายรายการ ราคาเพิ่ม 0 บาทสำหรับตัวเลือกที่ไม่มีค่าใช้จ่าย',
        'addLabel' => 'เพิ่มตัวเลือก',
        'limit' => App\Services\MenuCatalog::MAX_ADDONS,
        'rows' => $optionRows('addons', App\Models\MenuOption::ADDON),
    ])
    @include('back-office.menu.options', [
        'field' => 'spice_levels',
        'heading' => 'ระดับความเผ็ด',
        'label' => 'ชื่อระดับความเผ็ด',
        'hint' => 'เมื่อกำหนดระดับความเผ็ด ผู้สั่งจะต้องเลือก 1 ระดับ',
        'addLabel' => 'เพิ่มระดับความเผ็ด',
        'limit' => App\Services\MenuCatalog::MAX_SPICE_LEVELS,
        'rows' => $optionRows('spice_levels', App\Models\MenuOption::SPICE),
    ])

    <div class="menu-actions">
        <button class="menu-button menu-button--primary" type="submit">{{ $editing ? 'บันทึกการแก้ไข' : 'บันทึกเมนู' }}</button>
        @if ($inModal)
            <button class="menu-button" type="submit" formmethod="dialog" formnovalidate>ยกเลิก</button>
        @else
            <a class="menu-button" href="{{ route('back-office.menu.index') }}">ยกเลิก</a>
        @endif
    </div>
</form>
