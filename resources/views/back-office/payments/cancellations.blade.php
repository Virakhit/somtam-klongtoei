<details class="payment-ticket-column payment-cancellation-history">
    <summary>ประวัติการตัดรายการ <span class="payment-muted">{{ $cancellations->count() }} ครั้ง</span></summary>
    <ul role="list">
        @foreach ($cancellations as $cancellation)
            <li>
                <strong>{{ $cancellation->orderItem->menu_item_name }}</strong> · ตัดออก {{ $cancellation->quantity }} · {{ $cancellation->reason->label() }}
                @if ($cancellation->before_preparation !== null)
                    · {{ $cancellation->before_preparation ? 'ก่อนเริ่มทำ' : 'หลังเริ่มทำ' }}
                @endif
                <p class="payment-muted">
                    {{ $cancellation->cancelled_by_name ?? 'ไม่พบชื่อผู้ปรับรายการ' }} ·
                    <time datetime="{{ $cancellation->created_at->toIso8601String() }}">{{ $cancellation->created_at->tz('Asia/Bangkok')->format('d/m/Y H:i') }}</time>
                </p>
            </li>
        @endforeach
    </ul>
</details>
