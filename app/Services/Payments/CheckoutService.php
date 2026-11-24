<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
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
    ) {}

    public function quote(TableSession $tableSession, bool $withOrders = false): ?CheckoutQuote
    {
        return DB::transaction(function () use ($tableSession, $withOrders): ?CheckoutQuote {
            $session = TableSession::query()->sharedLock()->findOrFail($tableSession->getKey());

            return $session->closed_at === null
                ? $this->readQuote($session, CarbonImmutable::now('UTC'), withOrders: $withOrders)
                : null;
        }, 5);
    }

    public function selectPromotion(TableSession $tableSession, ?int $promotionId): void
    {
        DB::transaction(function () use ($tableSession, $promotionId): void {
            $session = $this->lockSession($tableSession);
            abort_if($session->closed_at !== null, 404);

            $selection = DB::table('payment_checkout_promotions')->where('table_session_id', $session->getKey());

            if ($promotionId === null) {
                $selection->delete();

                return;
            }

            $orders = $this->billableTotals($session);
            if ((int) $orders->order_count === 0) {
                throw ValidationException::withMessages(['promotion_id' => 'กรุณาสั่งอาหารก่อนเลือกโปรโมชัน']);
            }

            $this->promotions->quote($promotionId, (int) $orders->subtotal_satang, lockForUpdate: true);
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
            $session = $this->lockSession($tableSession);

            if (Payment::query()->where('table_session_id', $session->getKey())->exists()) {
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

            $payment = Payment::query()->create([
                'table_session_id' => $session->getKey(),
                'net_satang' => $quote->netSatang(),
                'discount_satang' => $quote->discountSatang,
                'payment_method' => $method,
                'cash_received_satang' => $method === PaymentMethod::Cash ? $receivedSatang : null,
                'confirmed_by' => $confirmer->getKey(),
                'confirmed_at' => $confirmedAt,
            ]);

            $this->sessions->closeAfterPayment($session->getKey(), $confirmedAt);

            return $payment;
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
        if ($orders === null) {
            $totals = $this->billableTotals($tableSession);
            $orderCount = (int) $totals->order_count;
            $subtotal = (int) $totals->subtotal_satang;
        } else {
            $orderCount = $orders->count();
            $subtotal = $orders->sum('total_satang');
        }
        $promotionId = DB::table('payment_checkout_promotions')
            ->where('table_session_id', $tableSession->getKey())->value('promotion_id');

        try {
            $promotion = $this->promotions->quote($promotionId, $subtotal, $at, $lockPromotion);
        } catch (ValidationException) {
            // A saved selection can expire or stop meeting the minimum before confirmation.
            $promotion = $this->promotions->quote(null, $subtotal, $at);
        }

        return new CheckoutQuote(
            $tableSession->getKey(),
            $orderCount,
            $subtotal,
            $promotion->discountSatang,
            $promotion->promotionId,
            $promotion->promotionName,
            $orders,
        );
    }

    private function billableTotals(TableSession $tableSession): object
    {
        return $this->billableOrders($tableSession)->toBase()
            ->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(total_satang), 0) AS subtotal_satang')->first();
    }

    /** @return Builder<Order> */
    private function billableOrders(TableSession $tableSession): Builder
    {
        return Order::query()->billable()->where('table_session_id', $tableSession->getKey());
    }

    private function lockSession(TableSession $tableSession): TableSession
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite's write lock provides serialization where SELECT FOR UPDATE has no effect.
            DB::table('table_sessions')->where('id', $tableSession->getKey())->update(['id' => DB::raw('id')]);
        }

        return TableSession::query()->lockForUpdate()->findOrFail($tableSession->getKey());
    }
}
