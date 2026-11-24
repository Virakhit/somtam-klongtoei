@props(['label', 'icon', 'href', 'primary' => false])

<a {{ $attributes->class(['overview-action', 'overview-action--primary' => $primary]) }} href="{{ $href }}">
    <x-back-office-icon :name="$icon" />
    <span>
        <strong>{{ $label }}</strong>
        @if ($slot->isNotEmpty())
            <small>{{ $slot }}</small>
        @endif
    </span>
    <x-back-office-icon class="overview-action__arrow" name="arrow-right" />
</a>
