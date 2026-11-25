@php
    $showClaim = $recentOrder && $canClaim($recentOrder);
@endphp

<section class="so-order-confirmation" data-order-success data-order-id="{{ $recentOrder?->id }}"
    aria-labelledby="so-confirmation-heading" @if (! $recentOrder) hidden @endif>
    <div class="so-confirmation-header">
        <span class="so-confirmation-icon"><x-back-office-icon name="check-circle" /></span>
        <div>
            <h2 id="so-confirmation-heading" tabindex="-1">ส่งออเดอร์แล้ว</h2>
            <p class="so-confirmation-reference" data-confirmation-reference>
                @if ($recentOrder)
                    ออเดอร์ #{{ $recentOrder->id }} · ยอดอาหาร ฿{{ number_format($recentOrder->history_order_satang / 100, 2) }}
                @endif
            </p>
        </div>
    </div>
    <div class="so-confirmation-actions">
        <div class="so-confirmation-claim" data-confirmation-claim @if (! $showClaim) hidden @endif>
            <p>เก็บออเดอร์ไว้ในบัญชีสมาชิกเพื่อดูย้อนหลังและรีวิวหลังปิดโต๊ะ</p>
            <div data-confirmation-form>
                @if ($showClaim)
                    @include('ordering.order-claim-form', ['order' => $recentOrder, 'claimButtonClass' => 'so-secondary'])
                @endif
            </div>
        </div>
        <a class="so-link so-confirmation-continue" href="{{ $menuUrl }}" data-confirmation-continue>สั่งต่อ <x-back-office-icon name="arrow-right" /></a>
    </div>
</section>
