@php($prefix = $index === null ? null : "$field.$index")
<div class="menu-option-row" data-option-row>
    @if (isset($row['id']) && is_scalar($row['id']))
        <input type="hidden" name="{{ $field }}[{{ $index }}][id]" data-field="id" value="{{ $row['id'] }}">
    @endif

    <label>
        {{ $label }}
        <input @if ($prefix !== null) name="{{ $field }}[{{ $index }}][name]" @endif
            data-field="name" value="{{ is_scalar($row['name'] ?? null) ? $row['name'] : '' }}" maxlength="80" required
            @if ($prefix !== null && $errors->has($prefix.'.name')) aria-invalid="true" @endif>
    </label>
    <label>
        ราคาเพิ่ม (บาท)
        <input @if ($prefix !== null) name="{{ $field }}[{{ $index }}][price]" @endif
            data-field="price" inputmode="decimal" value="{{ is_scalar($row['price'] ?? null) ? $row['price'] : '' }}" maxlength="8" required
            @if ($prefix !== null && $errors->has($prefix.'.price')) aria-invalid="true" @endif>
    </label>
    <button type="button" class="menu-button menu-button--danger" data-remove-option hidden>เอาออก</button>
</div>
