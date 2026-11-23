@props(['label', 'icon', 'tone' => 'green'])

<div {{ $attributes->class(['workspace-metric', 'tone-'.$tone]) }}>
    <div class="workspace-metric__icon"><x-back-office-icon :name="$icon" /></div>
    <div class="workspace-metric__body">
        <h2>{{ $label }}</h2>
        <p class="workspace-metric__value">{{ $slot }}</p>
        @isset($foot)
            <p class="workspace-metric__foot">{{ $foot }}</p>
        @endisset
    </div>
    {{ $visual ?? '' }}
</div>
