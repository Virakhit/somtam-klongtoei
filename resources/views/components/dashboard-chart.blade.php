@props(['items', 'unit', 'step' => null])

@php
    $step ??= max(1, (int) ceil(max(array_column($items, 'value')) / 3));
    $peak = $step * 3;
@endphp

<div {{ $attributes->class(['workspace-chart']) }}>
    <div class="workspace-chart__scale" aria-hidden="true">
        @for ($value = $peak; $value >= 0; $value -= $step)
            <span>{{ number_format($value) }}</span>
        @endfor
    </div>
    <div class="workspace-chart__plot">
        <ul class="workspace-chart__bars">
            @foreach ($items as $item)
                <li title="{{ $item['label'] }} · {{ number_format($item['value']) }} {{ $unit }}">
                    <span class="workspace-visually-hidden">{{ $item['label'] }} {{ number_format($item['value']) }} {{ $unit }}</span>
                    <span class="workspace-chart__bar" style="--fill: {{ $item['value'] / $peak * 100 }}%" aria-hidden="true"></span>
                </li>
            @endforeach
        </ul>
        <div class="workspace-chart__labels" aria-hidden="true">
            @foreach ($items as $item)
                <span>{{ $item['label'] }}</span>
            @endforeach
        </div>
    </div>
</div>
