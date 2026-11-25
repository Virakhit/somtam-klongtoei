@if ($order->source === \App\Enums\OrderSource::Qr)
    ลูกค้าสั่งผ่าน QR
@else
    ผู้บันทึกออเดอร์ <strong>{{ $order->placedBy?->backOfficeDisplayName() ?? 'ไม่พบชื่อผู้บันทึก' }}</strong>
@endif
