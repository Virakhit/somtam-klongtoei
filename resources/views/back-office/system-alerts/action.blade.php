@if ($action)
    <a class="alerts-row-link" href="{{ $action[0] }}">{{ $action[1] }} <x-back-office-icon name="arrow-right" /></a>
@else
    <span class="alerts-action-hint">แจ้งผู้ดูแลระบบพร้อมเวลาที่พบ</span>
@endif
