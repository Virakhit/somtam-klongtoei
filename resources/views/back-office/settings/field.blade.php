@php
    ['label' => $label, 'type' => $type, 'max' => $max] = $fields[$field];
    $hint = $fields[$field]['hint'] ?? null;
    $autocomplete = $fields[$field]['autocomplete'] ?? null;
    $id = 'shop-'.$field;
    $error = $invalid[$field] ?? null;
    $describedBy = $error ? $id.'-error' : ($hint ? $id.'-hint' : null);
@endphp

<div class="workspace-field shop-settings-field">
    <label for="{{ $id }}">
        {{ $label }}
        @if ($type !== 'select')
            <span>{{ $field === 'name' ? '(จำเป็น)' : '(ไม่บังคับ)' }}</span>
        @endif
    </label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $field }}" rows="3" maxlength="{{ $max }}"
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            data-settings-saved="{{ $saved[$field] }}">{{ "\n" }}{{ $values[$field] }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $field }}" required data-settings-saved="{{ $saved[$field] }}"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif>
            @if ($error)
                <option value="" disabled selected>เลือกวิธีจัดการสต็อก</option>
            @endif
            @foreach ($fields[$field]['options'] as $option)
                <option value="{{ $option->value }}" @selected($values[$field] === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $id }}" name="{{ $field }}" type="{{ $type }}" value="{{ $values[$field] }}"
            autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}" @required($field === 'name')
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            data-settings-saved="{{ $saved[$field] }}">
    @endif
    @if ($error)
        <p class="workspace-field__error" id="{{ $id }}-error">{{ $error }}</p>
    @endif
    @if ($hint)
        <p class="workspace-field__hint" id="{{ $id }}-hint" @if ($error) hidden @endif>{{ $hint }}</p>
    @endif
</div>
