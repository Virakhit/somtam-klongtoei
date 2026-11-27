@props(['items', 'unit', 'step' => null, 'decimals' => 0])

@php
    $largest = max([0, ...array_column($items, 'value')]);
    $step ??= max(1, (int) ceil($largest / 3));
    $peak = max($step * 3, $step * (int) ceil($largest / $step));
@endphp

<div {{ $attributes->class(['overview-chart']) }}>
    <div class="overview-chart__drawing" aria-hidden="true">
        <div class="overview-chart__scale">
            @for ($value = $peak; $value >= 0; $value -= $step)
                <span>{{ number_format($value) }}</span>
            @endfor
        </div>
        <div>
            <div class="overview-chart__bars">
                @foreach ($items as $item)
                    <div><span style="--bar: {{ $item['value'] / $peak * 100 }}%"></span></div>
                @endforeach
            </div>
            <div class="overview-chart__labels">
                @foreach ($items as $item)
                    <span>{{ $item['label'] }}</span>
                @endforeach
            </div>
        </div>
    </div>
    <details class="overview-chart__details">
        <summary>ดูตัวเลขในกราฟ <x-back-office-icon name="chevron" /></summary>
        <dl>
            @foreach ($items as $item)
                <div><dt>{{ $item['label'] }}</dt><dd>{{ number_format($item['value'], $decimals) }} {{ $unit }}</dd></div>
            @endforeach
        </dl>
    </details>
</div>
