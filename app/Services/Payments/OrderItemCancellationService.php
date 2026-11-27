<?php

namespace App\Services\Payments;

use App\Enums\OrderItemCancellationReason;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Order;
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

    public function preview(int $roundId, int $itemId, int $quantity, ?int $pickupOrderId = null): array
    {
        return DB::transaction(function () use ($roundId, $itemId, $quantity, $pickupOrderId): array {
            $round = CheckoutRoundLock::acquire($roundId);
            $this->assertRound($round, $pickupOrderId);
            $review = $this->review($round, $itemId, $quantity, pickupOrderId: $pickupOrderId);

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
        ?int $pickupOrderId = null,
    ): void {
        DB::transaction(function () use ($roundId, $itemId, $quantity, $reason, $requestId, $version, $expectedNet, $cashier, $pickupOrderId) {
            $round = CheckoutRoundLock::acquire($roundId);
            $this->assertRound($round, $pickupOrderId);
            $previous = OrderItemCancellation::query()->where('table_session_id', $round->id)
                ->where('request_id', $requestId)->first();

            if ($previous !== null) {
                abort_if($pickupOrderId !== null && (int) $previous->orderItem->order_id !== $pickupOrderId, 404);
                if ((int) $previous->order_item_id !== $itemId || $previous->quantity !== $quantity || $previous->reason !== $reason) {
                    throw ValidationException::withMessages(['item_cancellation' => 'รายการที่ส่งไม่ตรงกับการปรับที่บันทึกแล้ว']);
                }

                return;
            }

            $review = $this->review($round, $itemId, $quantity, lockPromotion: true, pickupOrderId: $pickupOrderId);
            if (! hash_equals($review['quote']->version(), $version) || $review['adjusted']->netTotalSatang !== $expectedNet) {
                throw ValidationException::withMessages(['item_cancellation' => 'บิลเปลี่ยนแล้ว กรุณาตรวจยอดและทวนการปรับรายการอีกครั้ง']);
            }

            $item = $review['item'];
            $beforePreparation = $item->order()->lockForUpdate()->firstOrFail()->status->isAwaitingPreparation();
            $item->increment('cancelled_quantity', $quantity, $beforePreparation ? [
                'preparation_cancelled_quantity' => $item->preparation_cancelled_quantity + $quantity,
            ] : []);
            OrderItemCancellation::query()->create([
                'table_session_id' => $round->id,
                'order_item_id' => $itemId,
                'request_id' => $requestId,
                'quantity' => $quantity,
                'before_preparation' => $beforePreparation,
                'reason' => $reason,
                'cancelled_by' => $cashier->id,
                'cancelled_by_name' => $cashier->backOfficeDisplayName(),
            ]);
        }, 5);
    }

    private function assertRound(TableSession $round, ?int $pickupOrderId): void
    {
        if ($pickupOrderId === null) {
            abort_if($round->table_id === null, 404);

            return;
        }

        abort_unless($round->isPickup(), 404);
        $order = Order::query()->whereBelongsTo($round)->where('source', OrderSource::Pickup->value)->findOrFail($pickupOrderId);
        if (! $round->acceptsOrders()) {
            throw ValidationException::withMessages(['item_cancellation' => 'ออเดอร์นี้บันทึกชำระเงินแล้ว จึงปรับรายการไม่ได้']);
        }
        if ($order->status !== OrderStatus::Ready) {
            throw ValidationException::withMessages(['item_cancellation' => 'ปรับรายการที่หน้ารับชำระได้เมื่อออเดอร์พร้อมรับ']);
        }
    }

    private function review(TableSession $round, int $itemId, int $quantity, bool $lockPromotion = false, ?int $pickupOrderId = null): array
    {
        if ($pickupOrderId === null && ($round->closed_at !== null || Payment::query()->whereBelongsTo($round)->exists())) {
            throw ValidationException::withMessages(['item_cancellation' => 'รอบโต๊ะนี้ปิดหรือรับชำระแล้ว จึงปรับรายการไม่ได้']);
        }

        $item = OrderItem::query()->whereHas('order', fn ($orders) => $orders->billable()->whereBelongsTo($round)
            ->when($pickupOrderId !== null, fn ($orders) => $orders->whereKey($pickupOrderId)))->findOrFail($itemId);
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
