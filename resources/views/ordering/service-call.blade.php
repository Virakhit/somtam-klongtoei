@php($call = app(\App\Services\TableServiceCalls::class)->status($tableSession->id))
<form class="so-wrap so-service-call" method="post" data-service-call
    action="{{ route('ordering.service-calls.store', $token, absolute: false) }}"
    data-status-url="{{ route('ordering.service-calls.show', $token, absolute: false) }}"
    data-state="{{ $call['state'] }}">
    @csrf
    <input type="hidden" name="from" value="{{ $active }}">
    <input type="hidden" name="after" value="{{ $call['after'] }}">
    <button type="submit" @disabled($call['state'] === 'pending')>
        <x-back-office-icon name="alert" />
        เรียกพนักงาน
    </button>
    <p data-call-status role="status" aria-atomic="true">{{ match ($call['state']) {
        'pending' => 'ส่งคำขอแล้ว กรุณารอพนักงาน',
        'acknowledged' => 'พนักงานรับเรื่องแล้ว',
        default => '',
    } }}</p>
    <a data-call-return hidden href="{{ route('ordering.orders.thanks', $token, absolute: false) }}">ดูสรุปรอบโต๊ะ</a>
</form>
