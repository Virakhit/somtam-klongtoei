@php
    $editing = $menuItem->exists;
    $formId = $formId ?? 'menu';
    $restoreInput = $restoreInput ?? true;
    if (! $restoreInput) {
        $errors = new Illuminate\Support\ViewErrorBag;
    }
    $imageError = $errors->first('image');
    $errorKeys = array_keys($errors->getMessages());
    $optionErrors = collect($errorKeys)->contains(fn ($key) => str_starts_with($key, 'addons') || str_starts_with($key, 'spice_levels'));
    $recipeErrors = collect($errorKeys)->contains(fn ($key) => $key === 'recipe_version' || str_starts_with($key, 'lines'));
    $value = fn ($key, $default = '') => is_scalar($input = $restoreInput ? old($key, $default) : $default) ? $input : '';
    $optionRows = function ($field, $type) use ($menuItem, $editing, $restoreInput) {
        $rows = $editing ? $menuItem->options->where('type', $type)->map(fn ($option) => [
            'id' => $option->id,
            'name' => $option->name,
            'price' => number_format($option->price_delta_satang / 100, 2, '.', ''),
        ])->values()->all() : [];

        // Both groups are submitted together, so absent rows after an error represent an empty group.
        $input = $restoreInput && session()->hasOldInput() ? old($field, []) : $rows;

        return is_array($input) ? array_values(array_filter($input, 'is_array')) : [];
    };
@endphp

<form class="menu-form" method="post" enctype="multipart/form-data" data-menu-editor="{{ $formId }}" data-menu-pending
    @if ($restoreInput && $errors->any()) data-menu-restored-draft @endif
    action="{{ $editing ? route('back-office.menu.update', $menuItem) : route('back-office.menu.store') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif
    @if ($inModal)
        @if ($editing)
            <input type="hidden" name="_menu_edit" value="{{ $menuItem->id }}">
        @else
            <input type="hidden" name="_menu_modal" value="1">
        @endif
    @endif

    <section class="menu-form-section menu-fields" aria-labelledby="{{ $formId }}-details">
        <div class="menu-section-heading menu-product-heading">
            <h2 id="{{ $formId }}-details" tabindex="-1">ข้อมูลเมนู</h2>
            <div class="menu-product-status">
                <span>{{ $editing ? 'สถานะขาย' : 'สถานะเมื่อบันทึก' }}</span>
                @include('back-office.menu.sale-badge', ['menuSubject' => $menuItem])
            </div>
        </div>
        <div class="menu-product-fields">
            <div class="menu-product-fields__main">
                <label for="{{ $formId }}-name">
                    <span>ชื่อเมนู <span class="menu-required" aria-hidden="true">จำเป็น</span></span>
                    <input id="{{ $formId }}-name" name="name" value="{{ $value('name', $menuItem->name) }}" maxlength="120" required
                        @if ($inModal && ! $restoreInput) autofocus @endif
                        @error('name') aria-invalid="true" aria-describedby="{{ $formId }}-name-error" @enderror>
                    @error('name') <span class="menu-field-error" id="{{ $formId }}-name-error">{{ $message }}</span> @enderror
                </label>
                <label for="{{ $formId }}-category">
                    หมวดอาหาร
                    <input id="{{ $formId }}-category" name="category" value="{{ $value('category', $menuItem->category) }}" maxlength="60"
                        placeholder="เช่น ส้มตำ หรือ จิ้มจุ่ม"
                        @error('category') aria-invalid="true" aria-describedby="{{ $formId }}-category-error" @enderror>
                    @error('category') <span class="menu-field-error" id="{{ $formId }}-category-error">{{ $message }}</span> @enderror
                </label>
                <label for="{{ $formId }}-price">
                    <span>ราคาขาย (บาท) <span class="menu-required" aria-hidden="true">จำเป็น</span></span>
                    <input id="{{ $formId }}-price" name="price" inputmode="decimal" placeholder="เช่น 65.00" maxlength="8" required
                        value="{{ $value('price', $editing ? number_format($menuItem->price_satang / 100, 2, '.', '') : '') }}"
                        @error('price') aria-invalid="true" aria-describedby="{{ $formId }}-price-error" @enderror>
                    @error('price') <span class="menu-field-error" id="{{ $formId }}-price-error">{{ $message }}</span> @enderror
                </label>
            </div>
            <div class="menu-image-field" data-menu-image>
                <h3>รูปเมนู</h3>
                <img class="menu-image-preview" src="{{ $menuItem->displayImageUrl() }}" alt="ตัวอย่างรูปเมนู" width="112" height="112"
                    data-menu-image-preview data-menu-image-fallback="{{ asset('images/menu-item-placeholder.webp') }}">
                <div>
                    <div class="menu-file-picker">
                        <label class="menu-button" for="{{ $formId }}-image">{{ $editing && $menuItem->imageUrl() ? 'เลือกรูปใหม่' : 'เลือกไฟล์รูป' }}</label>
                        <input id="{{ $formId }}-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                            aria-describedby="{{ $formId }}-image-hint{{ $imageError ? " {$formId}-image-error" : '' }}"
                            @if ($imageError) aria-invalid="true" @endif>
                    </div>
                    <p class="menu-file-name" data-menu-file-name role="status" hidden></p>
                    <p class="menu-hint" id="{{ $formId }}-image-hint">JPG, PNG หรือ WebP ไม่เกิน 2 MB</p>
                    @if ($imageError)
                        <p class="menu-field-error" id="{{ $formId }}-image-error">{{ $imageError }}</p>
                    @elseif ($restoreInput && $errors->any())
                        <p class="menu-hint" data-menu-image-reselect>หากเลือกไฟล์ไว้ ให้เลือกอีกครั้งก่อนบันทึก</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <details class="menu-form-optional" data-menu-optional @if (! $inModal || $errors->has('description')) open @endif>
        <summary>รายละเอียดเมนู</summary>
        <div class="menu-form-section">
            <label for="{{ $formId }}-description">
                รายละเอียดที่แสดงให้ลูกค้า
                <textarea id="{{ $formId }}-description" name="description" rows="2" maxlength="1000"
                    @error('description') aria-invalid="true" aria-describedby="{{ $formId }}-description-error" @enderror>{{ $value('description', $menuItem->description) }}</textarea>
                @error('description') <span class="menu-field-error" id="{{ $formId }}-description-error">{{ $message }}</span> @enderror
            </label>
        </div>
    </details>

    <details class="menu-form-optional" data-menu-optional @if (! $inModal || $optionErrors) open @endif>
        <summary>ตัวเลือกและระดับความเผ็ด</summary>
        <div class="menu-form-section">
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
        </div>
    </details>

    @isset($ingredients)
        <details class="menu-form-optional" data-menu-optional @if (! $inModal || $recipeErrors) open @endif>
            <summary id="{{ $formId }}-recipe">สูตรวัตถุดิบ</summary>
            <div class="menu-form-section menu-fields inventory">
                @if ($ingredients->isEmpty())
                    <p class="menu-hint">เพิ่มวัตถุดิบในคลังก่อนจึงจะจัดสูตรได้</p>
                    <div><a class="menu-button" href="{{ route('back-office.inventory.ingredients.create') }}" data-menu-leave>เพิ่มวัตถุดิบในคลัง</a></div>
                @else
                    <p class="menu-hint">ใส่ปริมาณต่อหนึ่งหน่วยขาย ระบบตัดสต๊อกเมื่อครัวเริ่มเตรียมออเดอร์</p>
                    @include('back-office.inventory.recipe-fields', ['recipe' => $editing ? $menuItem->inventoryRecipe : null, 'inventoryEditor' => true])
                @endif
            </div>
        </details>
    @endisset

    <div class="menu-actions menu-form-actions">
        @if ($inModal)
            <button class="menu-button" type="button" data-menu-dialog-close>ยกเลิก</button>
        @else
            <a class="menu-button" href="{{ route('back-office.menu.index') }}" data-menu-leave>ยกเลิก</a>
        @endif
        <button class="menu-button menu-button--primary" type="submit">{{ $editing ? 'บันทึกการแก้ไข' : 'บันทึกเมนู' }}</button>
    </div>
</form>
