<?php

namespace App\Services;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\StockShortageMode;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ShopSetting;
use App\Models\TableSession;
use App\Models\User;
use App\Services\Payments\CheckoutRoundLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class OrderService
{
    public function __construct(
        private readonly MenuCatalog $catalog,
        private readonly TableSessionService $tableSessions,
        private readonly InventoryService $inventory,
    ) {}

    /** @return array{order: Order, replayed: bool} */
    public function placeForStaff(TableSession $session, User $user, array $input): array
    {
        Gate::forUser($user)->authorize('create', Order::class);

        return $this->place($session->id, OrderSource::MobilePos, $user->id, $input);
    }

    /** @return array{order: Order, replayed: bool} */
    public function placeFromQr(string $token, array $input): array
    {
        $session = $this->tableSessions->resolveToken($token);
        abort_if($session === null, 404, 'QR นี้ใช้ไม่ได้หรือรอบโต๊ะปิดแล้ว');

        return $this->place($session->id, OrderSource::Qr, null, $input, GuestOrderOwnership::hashFor($session));
    }

    /** @return array{order: Order, replayed: bool} */
    public function placeForPickup(string $ownerHash, array $input): array
    {
        return $this->place(null, OrderSource::Pickup, null, $input, $ownerHash);
    }

    public function advance(Order $order, OrderStatus $target, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($order, $target, $actor): bool {
            $session = $this->lockOpenSession($order->table_session_id);
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_if($current->isPickup() && $target === OrderStatus::Served, 409, 'กรุณาบันทึกรับชำระจากหน้าส่งมอบออเดอร์กลับบ้าน');

            if ($current->status === $target) {
                return false;
            }

            abort_if($current->status->next() !== $target, 409, 'สถานะออเดอร์เปลี่ยนแล้ว กรุณาโหลดรายการอีกครั้ง');
            if ($target === OrderStatus::Accepted && ShopSetting::stockShortageMode() === StockShortageMode::PauseSales) {
                $this->inventory->ensureStockForAcceptance($current);
            }

            $current->status = $target;
            $current->save();

            if ($target === OrderStatus::Preparing) {
                $this->inventory->deductForPreparation(
                    $current, $actor, requireStock: ShopSetting::stockShortageMode() === StockShortageMode::PauseSales,
                );
            }

            if ($target === OrderStatus::Served) {
                $this->tableSessions->closePaidTableWhenFulfilled($session, now());
            }

            return true;
        }, 5);
    }

    public function cancel(Order $order, User $user): void
    {
        Gate::forUser($user)->authorize('cancel', $order);

        DB::transaction(function () use ($order, $user): void {
            $session = $this->lockOpenSession($order->table_session_id);
            abort_if($session->hasPayment(), 409, 'รอบนี้รับชำระแล้ว จึงยกเลิกออเดอร์ไม่ได้');
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($current->status === OrderStatus::Cancelled) {
                return;
            }

            $current->status = OrderStatus::Cancelled;
            $current->cancelled_by = $user->id;
            $current->cancelled_at = now();
            $current->save();
        }, 5);
    }

    /**
     * Net of item cancellations. To confirm payment, read this after locking the
     * session and before closing it, all within the payment transaction.
     */
    public function subtotalSatang(int $tableSessionId): int
    {
        $orders = Order::query()->billable()->where('table_session_id', $tableSessionId);
        $adjustments = OrderItem::query()
            ->whereIn('order_id', (clone $orders)->select('orders.id'))
            ->where('cancelled_quantity', '>', 0)
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(unit_price_satang * cancelled_quantity) AS cancelled_satang');

        // Read the orders and their adjustments in one statement so a concurrent
        // cancellation cannot land between two separate totals.
        return (int) $orders
            ->leftJoinSub($adjustments, 'item_adjustments', 'item_adjustments.order_id', '=', 'orders.id')
            ->selectRaw('COALESCE(SUM(orders.total_satang - COALESCE(item_adjustments.cancelled_satang, 0)), 0) AS subtotal')
            ->value('subtotal');
    }

    /** @return array{order: Order, replayed: bool} */
    private function place(?int $sessionId, OrderSource $source, ?int $userId, array $input, ?string $guestOwnerHash = null): array
    {
        $validated = Validator::make($input, [
            'request_id' => ['required', 'uuid'],
            'items' => ['required', 'array', 'list', 'max:30'],
            'items.*' => ['required', 'array'],
            'items.*.menu_item_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.expected_unit_price_satang' => ['sometimes', 'integer', 'min:0'],
            'items.*.option_ids' => ['sometimes', 'array', 'list', 'max:'.(MenuCatalog::MAX_ADDONS + 1)],
            'items.*.option_ids.*' => ['required', 'integer', 'min:1'],
        ], [
            'request_id.*' => 'รหัสส่งออเดอร์ไม่ถูกต้อง กรุณาเปิดหน้าสั่งใหม่',
            'items.*' => 'เลือกอาหาร 1–30 รายการต่อออเดอร์',
            'items.*.menu_item_id.*' => 'เลือกรายการอาหารให้ถูกต้อง',
            'items.*.quantity.*' => 'ระบุจำนวนอาหารตั้งแต่ 1 ถึง 99 ต่อรายการ',
            'items.*.option_ids.*' => 'ระบุตัวเลือกอาหารให้ถูกต้อง',
        ])->validate();

        $requestId = strtolower($validated['request_id']);
        $lines = array_map(function (array $line): array {
            $options = array_map('intval', $line['option_ids'] ?? []);
            sort($options, SORT_NUMERIC);

            return [
                'menu_item_id' => (int) $line['menu_item_id'],
                'quantity' => (int) $line['quantity'],
                'option_ids' => $options,
                ...(isset($line['expected_unit_price_satang']) ? ['expected_unit_price_satang' => (int) $line['expected_unit_price_satang']] : []),
            ];
        }, $validated['items']);
        $requestHash = hash('sha256', json_encode([$source->value, $userId, $lines], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($sessionId, $source, $userId, $lines, $requestId, $requestHash, $guestOwnerHash): array {
            $isPickup = $source === OrderSource::Pickup;
            $sessionId ??= $this->pickupSessionId($requestId);
            $session = CheckoutRoundLock::acquire($sessionId);
            abort_unless($session->isPickup() === $isPickup, 404);
            abort_if(! $isPickup && $session->closed_at !== null, 409, 'รอบโต๊ะนี้ปิดแล้ว');
            abort_if(! $isPickup && $session->hasPayment(), 409, 'รอบโต๊ะนี้รับชำระแล้ว');
            $existing = Order::query()->where('table_session_id', $sessionId)->where('request_id', $requestId)->first();

            if ($existing !== null) {
                abort_unless(
                    $existing->guest_owner_hash === $guestOwnerHash && hash_equals($existing->request_hash, $requestHash),
                    409,
                    'รหัสส่งออเดอร์นี้ถูกใช้แล้ว กรุณาเปิดหน้าสั่งใหม่',
                );

                return ['order' => $existing, 'replayed' => true];
            }
            abort_if($session->closed_at !== null, 409, 'ออเดอร์นี้ปิดแล้ว');

            $snapshots = array_map(function (array $line): array {
                $options = $line['selected_options'];
                $line['options_snapshot'] = $options;
                $line['base_price_satang'] = $line['unit_price_satang'] - array_sum(array_column($options, 'price_delta_satang'));
                $line['line_total_satang'] = $line['quantity'] * $line['unit_price_satang'];
                unset($line['selected_options']);

                return $line;
            }, $this->catalog->quoteLines($lines));

            if (ShopSetting::stockShortageMode() === StockShortageMode::PauseSales) {
                $this->inventory->ensureStockFor($snapshots);
            }

            $order = Order::query()->create([
                'table_session_id' => $sessionId,
                'placed_by' => $userId,
                'source' => $source,
                'status' => OrderStatus::Pending,
                'total_satang' => array_sum(array_column($snapshots, 'line_total_satang')),
                'request_id' => $requestId,
                'request_hash' => $requestHash,
                'guest_owner_hash' => $guestOwnerHash,
            ]);
            $order->items()->createMany($snapshots);

            return ['order' => $order, 'replayed' => false];
        }, 5);
    }

    private function pickupSessionId(string $requestId): int
    {
        $now = now();
        DB::table('table_sessions')->insertOrIgnore([
            'pickup_request_id' => $requestId,
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return TableSession::query()->forPickup()->where('pickup_request_id', $requestId)->sole()->id;
    }

    private function lockOpenSession(int $sessionId): TableSession
    {
        $session = CheckoutRoundLock::acquire($sessionId);
        abort_if($session->closed_at !== null, 409, $session->isPickup() ? 'ออเดอร์นี้ปิดแล้ว' : 'รอบโต๊ะนี้ปิดแล้ว');

        return $session;
    }
}
