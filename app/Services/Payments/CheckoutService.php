<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemCancellation;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\Promotions\PromotionQuote;
use App\Services\Promotions\PromotionService;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private TableSessionService $sessions,
        private PromotionService $promotions,
        private InventoryService $inventory,
    ) {}

    public function quote(TableSession $tableSession, bool $withOrders = false, bool $lockPromotion = false): ?CheckoutQuote
    {
        return DB::transaction(function () use ($tableSession, $withOrders, $lockPromotion): ?CheckoutQuote {
            $session = TableSession::query()->sharedLock()->findOrFail($tableSession->getKey());

            return $session->acceptsOrders()
                ? $this->readQuote($session, CarbonImmutable::now('UTC'), $lockPromotion, $withOrders)
                : null;
        }, 5);
    }

    public function selectPromotion(TableSession $tableSession, ?int $promotionId): void
    {
        DB::transaction(function () use ($tableSession, $promotionId): void {
            $session = CheckoutRoundLock::acquire($tableSession->id);
            abort_if($session->closed_at !== null, 404);
            abort_if($session->hasPayment(), 409, 'รอบโต๊ะนี้รับชำระแล้ว');

            $selection = DB::table('payment_checkout_promotions')->where('table_session_id', $session->getKey());

            if ($promotionId === null) {
                $selection->delete();

                return;
            }

            $orders = $this->billableTotals($session);
            if ((int) $orders->order_count === 0) {
                throw ValidationException::withMessages(['promotion_id' => 'กรุณาสั่งอาหารก่อนเลือกโปรโมชัน']);
            }

            $this->promotions->quote($promotionId, (int) $orders->original_satang - (int) $orders->cancelled_satang, lockForUpdate: true);
            $selection->updateOrInsert(['table_session_id' => $session->getKey()], ['promotion_id' => $promotionId]);
        }, 5);
    }

    public function confirm(
        TableSession $tableSession,
        User $confirmer,
        string $version,
        int $receivedSatang,
        PaymentMethod $method = PaymentMethod::Qr,
    ): Payment {
        return DB::transaction(function () use ($tableSession, $confirmer, $version, $receivedSatang, $method): Payment {
            $session = CheckoutRoundLock::acquire($tableSession->id);

            if ($session->hasPayment()) {
                throw ValidationException::withMessages(['checkout' => 'รอบโต๊ะนี้ยืนยันยอดแล้ว']);
            }

            if ($session->closed_at !== null) {
                throw ValidationException::withMessages(['checkout' => 'รอบโต๊ะนี้ปิดแล้ว']);
            }

            $confirmedAt = CarbonImmutable::now('UTC');
            $quote = $this->readQuote($session, $confirmedAt, lockPromotion: true);

            if (! hash_equals($quote->version(), $version)) {
                throw ValidationException::withMessages(['checkout' => 'ยอดของรอบนี้เปลี่ยนแล้ว กรุณาตรวจยอดใหม่ก่อนยืนยัน']);
            }

            if ($quote->orderCount === 0) {
                throw ValidationException::withMessages(['checkout' => 'รอบนี้ยังไม่มีออเดอร์ที่คิดเงินได้']);
            }

            if ($method === PaymentMethod::Cash && $receivedSatang < $quote->netSatang()) {
                throw ValidationException::withMessages(['received_baht' => 'เงินสดที่รับยังไม่พอกับยอดสุทธิของรอบนี้']);
            }

            if ($method === PaymentMethod::Qr && $receivedSatang !== $quote->netSatang()) {
                throw ValidationException::withMessages(['received_baht' => 'ยอดโอนที่ตรวจแล้วไม่ตรงกับยอดสุทธิของรอบนี้']);
            }

            $stockWarning = $this->inventory->checkoutStockWarning($session);
            if ($stockWarning !== null) {
                throw ValidationException::withMessages(['checkout' => $stockWarning]);
            }

            $payment = Payment::query()->create([
                'table_session_id' => $session->getKey(),
                'net_satang' => $quote->netSatang(),
                'discount_satang' => $quote->discountSatang,
                'payment_method' => $method,
                'cash_received_satang' => $method === PaymentMethod::Cash ? $receivedSatang : null,
                'confirmed_by' => $confirmer->getKey(),
                'confirmed_at' => $confirmedAt,
            ]);

            if ($session->isPickup()) {
                // PickupCheckout records handover in the same transaction.
                $this->sessions->closeAfterPayment($session->id, $confirmedAt);
            } else {
                $this->sessions->closePaidTableWhenFulfilled($session, $confirmedAt);
            }

            return $payment;
        }, 5);
    }

    public function closeWithoutPayment(TableSession $tableSession, User $closer, string $reason): void
    {
        DB::transaction(function () use ($tableSession, $closer, $reason): void {
            $session = CheckoutRoundLock::acquire($tableSession->id);
            abort_unless($closer->canAny(['access-shop', 'access-admin', 'access-employee']), 403);
            abort_if($session->isPickup(), 404);

            if (! $session->acceptsOrders()) {
                throw ValidationException::withMessages(['checkout' => 'รอบโต๊ะนี้ปิดหรือรับชำระแล้ว']);
            }

            if ($this->billableOrders($session)->exists()) {
                throw ValidationException::withMessages(['checkout' => 'ยังมีออเดอร์ที่ต้องยืนยันยอด กรุณาตรวจบิลอีกครั้ง']);
            }

            $session->unpaidClosure()->create(['closed_by' => $closer->id, 'reason' => $reason]);
            $session->closed_at = CarbonImmutable::now('UTC');
            $session->save();
        }, 5);
    }

    private function readQuote(
        TableSession $tableSession,
        CarbonImmutable $at,
        bool $lockPromotion = false,
        bool $withOrders = false,
    ): CheckoutQuote {
        $orders = $withOrders
            ? $this->billableOrders($tableSession)
                ->with(['items' => fn ($query) => $query->orderBy('id'), 'items.menuItem:id,image_path'])
                ->orderBy('id')->get()
            : null;
        $totals = $this->billableTotals($tableSession);
        $subtotal = (int) $totals->original_satang - (int) $totals->cancelled_satang;
        $cancellations = OrderItemCancellation::query()->where('table_session_id', $tableSession->id)
            ->when($withOrders, fn ($query) => $query->with('orderItem')->latest('id'),
                fn ($query) => $query->select('id'))
            ->get();
        $promotionId = DB::table('payment_checkout_promotions')
            ->where('table_session_id', $tableSession->getKey())->value('promotion_id');

        $promotion = $this->promotionForSubtotal($promotionId, $subtotal, $at, $lockPromotion);

        return new CheckoutQuote(
            $tableSession->getKey(),
            (int) $totals->order_count,
            $subtotal,
            $promotion->discountSatang,
            $promotion->promotionId,
            $promotion->promotionName,
            $orders,
            $cancellations,
            (int) $totals->latest_order_id,
            $withOrders ? $this->inventory->checkoutStockWarning($tableSession) : null,
        );
    }

    private function billableTotals(TableSession $tableSession): object
    {
        $orders = $this->billableOrders($tableSession)->toBase();
        $cancelled = OrderItem::query()->whereIn('order_id', (clone $orders)->select('id'))
            ->where('cancelled_quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(unit_price_satang * cancelled_quantity), 0)');

        return $orders->selectRaw('COUNT(*) AS order_count, MAX(id) AS latest_order_id, COALESCE(SUM(total_satang), 0) AS original_satang')
            ->selectSub($cancelled, 'cancelled_satang')->first();
    }

    /** @return Builder<Order> */
    private function billableOrders(TableSession $tableSession): Builder
    {
        // Preserve stored totals for orders without item rows.
        return Order::query()->billable()->whereBelongsTo($tableSession)
            ->when(! $tableSession->isPickup(), fn (Builder $orders) => $orders->where(
                fn (Builder $orders) => $orders->whereDoesntHave('items')
                    ->orWhereHas('items', fn (Builder $items) => $items->whereColumn('quantity', '>', 'cancelled_quantity'))
            ));
    }

    public function promotionForSubtotal(?int $promotionId, int $subtotal, CarbonImmutable $at, bool $lockPromotion = false): PromotionQuote
    {
        try {
            return $this->promotions->quote($promotionId, $subtotal, $at, $lockPromotion);
        } catch (ValidationException) {
            // A saved selection can expire or stop meeting the minimum before confirmation.
            return $this->promotions->quote(null, $subtotal, $at);
        }
    }
}
