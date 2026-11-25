<?php

namespace App\Services\Payments;

use App\Enums\OrderItemCancellationReason;
use App\Models\OrderItem;
use App\Models\OrderItemCancellation;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderItemCancellationService
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function preview(int $roundId, int $itemId, int $quantity): array
    {
        return DB::transaction(function () use ($roundId, $itemId, $quantity): array {
            $round = CheckoutRoundLock::acquire($roundId);
            $review = $this->review($round, $itemId, $quantity);

            return $review + ['round' => $round->load('table')];
        }, 5);
    }

    public function cancel(
        int $roundId,
        int $itemId,
        int $quantity,
        OrderItemCancellationReason $reason,
        string $requestId,
        string $version,
        int $expectedNet,
        User $cashier,
    ): void {
        DB::transaction(function () use ($roundId, $itemId, $quantity, $reason, $requestId, $version, $expectedNet, $cashier) {
            $round = CheckoutRoundLock::acquire($roundId);
            abort_if($round->table_id === null, 404);
            $previous = OrderItemCancellation::query()->where('table_session_id', $round->id)
                ->where('request_id', $requestId)->first();

            if ($previous !== null) {
                if ((int) $previous->order_item_id !== $itemId || $previous->quantity !== $quantity || $previous->reason !== $reason) {
                    throw ValidationException::withMessages(['item_cancellation' => 'รายการที่ส่งไม่ตรงกับการปรับที่บันทึกแล้ว']);
                }

                return;
            }

            $review = $this->review($round, $itemId, $quantity, lockPromotion: true);
            if (! hash_equals($review['quote']->version(), $version) || $review['adjusted']->netTotalSatang !== $expectedNet) {
                throw ValidationException::withMessages(['item_cancellation' => 'บิลเปลี่ยนแล้ว กรุณาตรวจยอดและทวนการปรับรายการอีกครั้ง']);
            }

            $review['item']->increment('cancelled_quantity', $quantity);
            OrderItemCancellation::query()->create([
                'table_session_id' => $round->id,
                'order_item_id' => $itemId,
                'request_id' => $requestId,
                'quantity' => $quantity,
                'reason' => $reason,
                'cancelled_by' => $cashier->id,
                'cancelled_by_name' => $cashier->backOfficeDisplayName(),
            ]);
        }, 5);
    }

    private function review(TableSession $round, int $itemId, int $quantity, bool $lockPromotion = false): array
    {
        abort_if($round->table_id === null, 404);
        if ($round->closed_at !== null || Payment::query()->whereBelongsTo($round)->exists()) {
            throw ValidationException::withMessages(['item_cancellation' => 'รอบโต๊ะนี้ปิดแล้ว จึงปรับรายการไม่ได้']);
        }

        $item = OrderItem::query()->whereHas('order', fn ($orders) => $orders->billable()->whereBelongsTo($round))->findOrFail($itemId);
        if ($quantity < 1 || $quantity > $item->chargedQuantity()) {
            throw ValidationException::withMessages(['item_cancellation' => 'เลือกจำนวนได้ไม่เกินจำนวนที่ยังอยู่ในบิล']);
        }

        $quote = $this->checkout->quote($round, lockPromotion: $lockPromotion);
        $deduction = $quantity * $item->unit_price_satang;
        $adjusted = $this->checkout->promotionForSubtotal(
            $quote->promotionId, $quote->subtotalSatang - $deduction, CarbonImmutable::now('UTC'), $lockPromotion,
        );

        return compact('item', 'quote', 'deduction', 'adjusted');
    }
}
