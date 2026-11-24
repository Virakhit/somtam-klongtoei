@php
    $archived = $menuSubject->trashed();
    $available = $menuSubject->is_available ?? true;
@endphp
<span @class(['menu-badge', 'menu-badge--archived' => $archived, 'menu-badge--available' => ! $archived && $available, 'menu-badge--paused' => ! $archived && ! $available])>
    {{ $archived ? 'เก็บแล้ว' : ($available ? 'เปิดขาย' : 'ปิดขาย') }}
</span>
