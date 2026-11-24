@props(['name', 'label', 'type' => 'text', 'value' => '', 'hint' => null])

@php
    $error = $errors->first($name);
    $input = old($name, $value);
    $passwordLabel = $name === 'password_confirmation' ? 'รหัสผ่านที่ยืนยัน' : $label;
    $descriptions = collect([$hint ? $name.'-hint' : null, $error ? $name.'-error' : null])->filter()->implode(' ');
@endphp

<div class="customer-field">
    <label for="{{ $name }}">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $name }}-hint" class="customer-field__hint">{{ $hint }}</p>
    @endif

    <div @class(['customer-field__control', 'customer-field__control--secret' => $type === 'password'])>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" required {{ $attributes }}
            @if ($type === 'email') inputmode="email" autocapitalize="none" spellcheck="false" @endif
            @unless ($type === 'password') value="{{ is_string($input) ? $input : $value }}" @endunless
            @if ($error) aria-invalid="true" @endif
            @if ($descriptions) aria-describedby="{{ $descriptions }}" @endif>
        @if ($type === 'password')
            <button type="button" class="customer-password-toggle" aria-controls="{{ $name }}"
                aria-label="แสดง{{ $passwordLabel }}" data-customer-password data-field-label="{{ $passwordLabel }}" hidden>แสดง</button>
        @endif
    </div>

    @if ($error)
        <p id="{{ $name }}-error" class="customer-field__error">{{ $error }}</p>
    @endif
</div>
