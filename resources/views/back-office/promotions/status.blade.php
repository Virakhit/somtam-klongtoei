@php
    [$status, $tone] = match (true) {
        ! $promotion->is_active => ['ปิดโปร', 'off'],
        $promotion->ends_at <= $now => ['หมดอายุ', 'off'],
        $promotion->starts_at > $now => ['รอเริ่ม', 'scheduled'],
        default => ['ใช้งานได้', 'active'],
    };
@endphp

<span class="promotion-badge promotion-badge--{{ $tone }}">{{ $status }}</span>
