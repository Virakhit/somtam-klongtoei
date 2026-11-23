@extends('back-office.menu.layout', ['title' => $menuItem->exists ? 'แก้ไขเมนู' : 'เพิ่มเมนู'])

@section('menu-head')
    <script src="{{ asset('js/back-office-menu.js') }}" defer></script>
@endsection

@section('menu-content')
    @php
        $editing = $menuItem->exists;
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

    <a class="menu-back" href="{{ route('back-office.menu.index') }}">‹ กลับไปหน้าจัดการเมนู</a>
    <div class="menu-heading"><h1>{{ $editing ? 'แก้ไขเมนู' : 'เพิ่มเมนู' }}</h1></div>

    <form class="menu-form" method="post" action="{{ $editing ? route('back-office.menu.update', $menuItem) : route('back-office.menu.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <section class="menu-card menu-fields" aria-labelledby="menu-details">
            <h2 id="menu-details">ข้อมูลเมนู</h2>
            <label for="menu-name">
                ชื่อเมนู
                <input id="menu-name" name="name" value="{{ $value('name', $menuItem->name) }}" maxlength="120" required
                    @error('name') aria-invalid="true" aria-describedby="menu-name-error" @enderror>
                @error('name') <span class="menu-field-error" id="menu-name-error">{{ $message }}</span> @enderror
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
            <a class="menu-button" href="{{ route('back-office.menu.index') }}">ยกเลิก</a>
        </div>
    </form>

    @if ($editing)
        @can('delete', $menuItem)
            <details class="menu-card menu-disclosure menu-archive">
                <summary>เก็บเมนูออกจากการขาย</summary>
                <p>เมนูจะหายจากหน้าสั่งอาหารและประวัติออเดอร์เดิมยังอยู่</p>
                <form method="post" action="{{ route('back-office.menu.destroy', $menuItem) }}">
                    @csrf
                    @method('DELETE')
                    <button class="menu-button menu-button--danger" type="submit">ยืนยันเก็บเมนู</button>
                </form>
            </details>
        @endcan
    @endif
@endsection
