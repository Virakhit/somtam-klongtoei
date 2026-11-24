@php
    $occurredAt = $alert['occurred_at'] ?? '';
    [$date, $time] = array_pad(explode(' ', $occurredAt, 2), 2, '');
@endphp

<tr role="row" data-alert-category="{{ $alert['category'] ?? '' }}" data-alert-time="{{ $occurredAt }}">
    <th scope="row" role="rowheader" data-alerts-row-category>{{ $alert['category'] ?? '' }}</th>
    <td role="cell" class="alerts-time-cell">
        <span class="alerts-mobile-label" aria-hidden="true">พบล่าสุด (เวลาไทย)</span>
        <time data-alerts-row-time @if ($date !== '') datetime="{{ implode('-', array_reverse(explode('/', $date))).'T'.$time.'+07:00' }}" @endif>
            <strong data-alerts-clock>{{ $time }}</strong>
            <span data-alerts-date>{{ $date }}</span>
        </time>
    </td>
    <td role="cell" class="alerts-action-cell" data-alerts-row-action>
        @include('back-office.system-alerts.action', ['action' => $action])
    </td>
</tr>
