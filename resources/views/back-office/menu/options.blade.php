<fieldset class="menu-options" data-menu-options="{{ $field }}" data-limit="{{ $limit }}" data-form-id="{{ $formId }}">
    <legend class="menu-options__legend" id="{{ $formId }}-{{ $field }}" tabindex="-1">{{ $heading }}</legend>
    <p class="menu-hint">{{ $hint }}</p>
    @error($field) <p class="menu-field-error">{{ $message }}</p> @enderror
    <div class="menu-options__rows" data-option-rows>
        @foreach ($rows as $index => $row)
            @include('back-office.menu.option-row')
        @endforeach
    </div>
    <template data-option-template>
        @include('back-office.menu.option-row', ['index' => null, 'row' => ['price' => '0']])
    </template>
    <button type="button" class="menu-button" data-add-option hidden><x-back-office-icon name="plus" /> {{ $addLabel }}</button>
</fieldset>
