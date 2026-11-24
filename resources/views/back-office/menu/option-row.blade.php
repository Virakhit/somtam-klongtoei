@php($prefix = $index === null ? null : "$field.$index")
@php($rowId = "$formId-$field-$index")
@php($nameError = $prefix === null ? null : ($errors->first($prefix.'.name') ?: $errors->first($prefix.'.id')))
<div class="menu-option-row" data-option-row>
    @if (isset($row['id']) && is_scalar($row['id']))
        <input type="hidden" name="{{ $field }}[{{ $index }}][id]" data-field="id" value="{{ $row['id'] }}">
    @endif

    <label>
        {{ $label }}
        <input @if ($prefix !== null) id="{{ $rowId }}-name" name="{{ $field }}[{{ $index }}][name]" @endif
            data-field="name" value="{{ is_scalar($row['name'] ?? null) ? $row['name'] : '' }}" maxlength="80" required
            @if ($nameError) aria-invalid="true" aria-describedby="{{ $rowId }}-name-error" @endif>
        @if ($nameError)
            <span class="menu-field-error" id="{{ $rowId }}-name-error">{{ $nameError }}</span>
        @endif
    </label>
    <label>
        ราคาเพิ่ม (บาท)
        <input @if ($prefix !== null) id="{{ $rowId }}-price" name="{{ $field }}[{{ $index }}][price]" @endif
            data-field="price" inputmode="decimal" value="{{ is_scalar($row['price'] ?? null) ? $row['price'] : '' }}" maxlength="8" required
            @if ($prefix !== null && $errors->has($prefix.'.price')) aria-invalid="true" aria-describedby="{{ $rowId }}-price-error" @endif>
        @if ($prefix !== null && $errors->has($prefix.'.price'))
            <span class="menu-field-error" id="{{ $rowId }}-price-error">{{ $errors->first($prefix.'.price') }}</span>
        @endif
    </label>
    <button type="button" class="menu-button menu-button--danger" data-remove-option hidden>เอาออก</button>
</div>
