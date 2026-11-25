<?php

namespace App\Services\Reviews;

use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use App\Services\GuestOrderOwnership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

final class OrderClaim
{
    public const SESSION_KEY = 'selected_qr_order_claim';

    public const REVIEW_ROUND_SESSION = 'customer_review_round';

    public function select(TableSession $round, int $orderId, ?User $member): RedirectResponse
    {
        $order = $this->guestOrders($round)->find($orderId);
        throw_if($order === null, new OrderClaimUnavailable(404, 'เปิดออเดอร์นี้จากเบราว์เซอร์ปัจจุบันไม่ได้'));
        $this->requireClaimWindow($round);
        throw_if($order->customer_user_id !== null, new OrderClaimUnavailable(409, 'ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว'));

        // Only this verified selection can survive sign-in. Never copy the guest secret.
        Session::put(self::SESSION_KEY, ['order' => $order->id, 'round' => $round->id, 'member' => $member?->id]);
        Session::forget(self::REVIEW_ROUND_SESSION);

        return $member ? to_route('customer.claim.show', $order->id) : to_route('customer.login');
    }

    /** @return Collection<int, Order> */
    public function claimableOrders(TableSession $round): Collection
    {
        return $this->guestOrders($round)->whereNull('customer_user_id')->latest('id')->get(['id', 'created_at']);
    }

    private function guestOrders(TableSession $round): Builder
    {
        return Order::query()->whereBelongsTo($round)->where('source', OrderSource::Qr)
            ->whereNotNull('guest_owner_hash')->where('guest_owner_hash', GuestOrderOwnership::existingHashFor($round));
    }

    public static function guestSelection(): ?array
    {
        $selection = Session::get(self::SESSION_KEY);

        return $selection && $selection['member'] === null ? $selection : null;
    }

    public static function afterLogin(?array $selection, User $member): RedirectResponse
    {
        $menu = Session::pull('customer_qr_menu');
        $reviewRound = Session::pull(self::REVIEW_ROUND_SESSION);
        if ($selection === null) {
            if ($reviewRound !== null) {
                $history = to_route('customer.orders.index', ['round' => $reviewRound]);
                $round = TableSession::find($reviewRound);

                return $round?->closed_at !== null && ! $round->isWithinClosedRoundWindow()
                    ? $history->with('review_notice', 'หมดเวลารีวิวแล้ว คุณยังดูออเดอร์ย้อนหลังได้')
                    : $history;
            }

            return $menu
                ? to_route('ordering.orders.create', $menu['token'])->with('customer_qr_menu_return', $menu)
                : to_route('customer.profile');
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
        $this->requireClaimWindow($round);
        $order = Order::query()->whereBelongsTo($round)->where('source', OrderSource::Qr)
            ->whereNotNull('guest_owner_hash')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        throw_if($order->customer_user_id !== null, new OrderClaimUnavailable(409, 'ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว'));

        return $order->setRelation('tableSession', $round);
    }

    public function confirm(int $id, User $member): Order
    {
        $order = DB::transaction(function () use ($id, $member): Order {
            $order = $this->selectedOrder($id, $member, lock: true);
            $updated = Order::query()->whereKey($order->id)->whereNull('customer_user_id')
                ->update(['customer_user_id' => $member->id]);
            throw_unless($updated === 1, new OrderClaimUnavailable(409, 'ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว'));

            return $order;
        }, 5);

        Session::forget(self::SESSION_KEY);

        return $order;
    }

    private function requireClaimWindow(TableSession $round): void
    {
        if ($round->closed_at !== null && ! $round->isWithinClosedRoundWindow()) {
            throw new OrderClaimUnavailable(409, 'หมดเวลารีวิวแล้ว จึงเก็บออเดอร์นี้เพิ่มไม่ได้');
        }
    }
}
