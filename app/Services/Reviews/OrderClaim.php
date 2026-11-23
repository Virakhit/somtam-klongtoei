<?php

namespace App\Services\Reviews;

use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use App\Services\GuestOrderOwnership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

final class OrderClaim
{
    public const SESSION_KEY = 'selected_qr_order_claim';

    public function select(TableSession $round, int $orderId, ?User $member): RedirectResponse
    {
        $order = Order::query()->whereBelongsTo($round)->where('source', OrderSource::Qr)
            ->where('guest_owner_hash', GuestOrderOwnership::hashFor($round))->findOrFail($orderId);
        abort_if($order->customer_user_id !== null, 409, 'ออเดอร์นี้ผูกบัญชีแล้ว');

        // Only this verified selection can survive sign-in. Never copy the guest secret.
        Session::put(self::SESSION_KEY, ['order' => $order->id, 'round' => $round->id, 'member' => $member?->id]);

        return $member ? to_route('customer.claim.show', $order->id) : to_route('customer.login');
    }

    public static function guestSelection(): ?array
    {
        $selection = Session::get(self::SESSION_KEY);

        return $selection && $selection['member'] === null ? $selection : null;
    }

    public static function afterLogin(?array $selection, User $member): RedirectResponse
    {
        if ($selection === null) {
            return to_route('customer.profile');
        }

        $selection['member'] = $member->id;
        Session::put(self::SESSION_KEY, $selection);

        return to_route('customer.claim.show', $selection['order']);
    }

    public function selectedOrder(int $id, User $member, bool $lock = false): Order
    {
        $intent = Session::get(self::SESSION_KEY);
        abort_unless($intent && $intent['order'] === $id && $intent['member'] === $member->id, 404);

        // Lock the same round as checkout so confirmation and closure serialize.
        if ($lock && DB::getDriverName() === 'sqlite') {
            DB::table('table_sessions')->where('id', $intent['round'])->update(['id' => DB::raw('id')]);
        }
        $round = TableSession::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($intent['round']);
        abort_if($round->closed_at !== null, 409, 'รอบโต๊ะปิดแล้ว ไม่สามารถผูกออเดอร์เพิ่มได้');
        $order = Order::query()->whereBelongsTo($round)->where('source', OrderSource::Qr)
            ->whereNotNull('guest_owner_hash')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        abort_if($order->customer_user_id !== null, 409, 'ออเดอร์นี้ผูกบัญชีแล้ว');

        return $order;
    }

    public function confirm(int $id, User $member): void
    {
        DB::transaction(function () use ($id, $member): void {
            $order = $this->selectedOrder($id, $member, lock: true);
            $updated = Order::query()->whereKey($order->id)->whereNull('customer_user_id')
                ->update(['customer_user_id' => $member->id]);
            abort_unless($updated === 1, 409, 'ออเดอร์นี้ผูกบัญชีแล้ว');
        }, 5);

        Session::forget(self::SESSION_KEY);
    }
}
