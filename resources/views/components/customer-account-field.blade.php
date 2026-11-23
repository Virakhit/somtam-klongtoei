@props(['name', 'label', 'type' => 'text', 'value' => '', 'icon'])
<div class="form-field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="form-field__input">
        <x-back-office-icon :name="$icon" />
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" required {{ $attributes }}
               @unless ($type === 'password') value="{{ is_string(old($name, $value)) ? old($name, $value) : $value }}" @endunless
               @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    </div>
    @error($name)
        <p id="{{ $name }}-error" class="field-error" role="alert">{{ $message }}</p>
    @enderror
</div>
