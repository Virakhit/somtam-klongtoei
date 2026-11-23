<fieldset class="menu-card menu-fields menu-options" data-menu-options="{{ $field }}" data-limit="{{ $limit }}">
    <legend class="menu-options__legend">{{ $heading }}</legend>
    <p class="menu-hint">{{ $hint }}</p>
    <div class="menu-options__rows" data-option-rows>
        @foreach ($rows as $index => $row)
            @include('back-office.menu.option-row')
        @endforeach
    </div>
    <template data-option-template>
        @include('back-office.menu.option-row', ['index' => null, 'row' => ['price' => '0']])
    </template>
    <button type="button" class="menu-button" data-add-option hidden>{{ $addLabel }}</button>
</fieldset>
