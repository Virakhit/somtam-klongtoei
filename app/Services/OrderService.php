<?php

namespace App\Services;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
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

    public function advance(Order $order, OrderStatus $target, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($order, $target, $actor): bool {
            $this->lockOpenSession($order->table_session_id);
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($current->status === $target) {
                return false;
            }

            abort_if($current->status->next() !== $target, 409, 'สถานะออเดอร์เปลี่ยนแล้ว กรุณาโหลดรายการอีกครั้ง');
            $current->status = $target;
            $current->save();

            if ($target === OrderStatus::Preparing) {
                $this->inventory->deductForPreparation($current, $actor);
            }

            return true;
        }, 5);
    }

    public function cancel(Order $order, User $user): void
    {
        Gate::forUser($user)->authorize('cancel', $order);

        DB::transaction(function () use ($order, $user): void {
            $this->lockOpenSession($order->table_session_id);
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
     * To confirm payment, read this after locking the session and before closing
     * it, all within the payment transaction.
     */
    public function subtotalSatang(int $tableSessionId): int
    {
        return (int) Order::query()->billable()->where('table_session_id', $tableSessionId)->sum('total_satang');
    }

    /** @return array{order: Order, replayed: bool} */
    private function place(int $sessionId, OrderSource $source, ?int $userId, array $input, ?string $guestOwnerHash = null): array
    {
        $validated = Validator::make($input, [
            'request_id' => ['required', 'uuid'],
            'items' => ['required', 'array', 'list', 'max:30'],
            'items.*' => ['required', 'array'],
            'items.*.menu_item_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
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
            ];
        }, $validated['items']);
        $requestHash = hash('sha256', json_encode([$source->value, $userId, $lines], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($sessionId, $source, $userId, $lines, $requestId, $requestHash, $guestOwnerHash): array {
            $this->lockOpenSession($sessionId);
            $existing = Order::query()->where('table_session_id', $sessionId)->where('request_id', $requestId)->first();

            if ($existing !== null) {
                abort_unless(
                    $existing->guest_owner_hash === $guestOwnerHash && hash_equals($existing->request_hash, $requestHash),
                    409,
                    'รหัสส่งออเดอร์นี้ถูกใช้แล้ว กรุณาเปิดหน้าสั่งใหม่',
                );

                return ['order' => $existing, 'replayed' => true];
            }

            $snapshots = array_map(function (array $line): array {
                $options = $line['selected_options'];
                $line['options_snapshot'] = $options;
                $line['base_price_satang'] = $line['unit_price_satang'] - array_sum(array_column($options, 'price_delta_satang'));
                $line['line_total_satang'] = $line['quantity'] * $line['unit_price_satang'];
                unset($line['selected_options']);

                return $line;
            }, $this->catalog->quoteLines($lines));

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

    private function lockOpenSession(int $sessionId): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite serializes writers and ignores SELECT FOR UPDATE.
            DB::table('table_sessions')->where('id', $sessionId)->update(['id' => DB::raw('id')]);
        }

        $session = TableSession::query()->lockForUpdate()->findOrFail($sessionId);
        abort_if($session->closed_at !== null, 409, 'รอบโต๊ะนี้ปิดแล้ว');
    }
}
