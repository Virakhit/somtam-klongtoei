<div class="menu-notice menu-notice--error" role="alert" @if ($focusErrors ?? false) tabindex="-1" data-menu-error-summary @endif>
    <strong>ตรวจสอบข้อมูลก่อนบันทึก</strong>
    <ul>
        @foreach ($errors->getMessages() as $key => $messages)
            @php
                $target = match (true) {
                    in_array($key, ['name', 'category', 'description', 'price', 'image'], true) => $key,
                    preg_match('/^(addons|spice_levels)\.(\d+)(?:\.(name|price|id))?$/', $key, $parts) === 1 => $parts[1].'-'.$parts[2].'-'.(($parts[3] ?? '') === 'price' ? 'price' : 'name'),
                    str_starts_with($key, 'addons') => 'addons',
                    str_starts_with($key, 'spice_levels') => 'spice_levels',
                    $key === 'recipe_version' || str_starts_with($key, 'lines') => 'recipe',
                    default => null,
                };
            @endphp
            @foreach ($messages as $error)
                <li>
                    @if ($target && ! empty($errorFormId))
                        <a href="#{{ $errorFormId }}-{{ $target }}" data-menu-error-link data-menu-error-key="{{ $key }}">{{ $error }}</a>
                    @else
                        {{ $error }}
                    @endif
                </li>
            @endforeach
        @endforeach
    </ul>
</div>
