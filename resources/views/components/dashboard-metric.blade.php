@props(['label', 'icon', 'note' => null])

<div {{ $attributes->class(['overview-metric']) }}>
    <dt><span class="overview-metric__icon"><x-back-office-icon :name="$icon" /></span>{{ $label }}</dt>
    <dd>
        <strong>{{ $slot }}</strong>
        @if ($note)
            <small>{{ $note }}</small>
        @endif
    </dd>
</div>
