<?php

namespace App\Services\Reviews;

use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use App\Services\GuestOrderOwnership;
use App\Services\Payments\CheckoutRoundLock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

final class OrderClaim
{
    public const SESSION_KEY = 'selected_qr_order_claim';

    public const REVIEW_ROUND_SESSION = 'customer_review_round';

    public function select(TableSession $round, int $orderId, ?User $member): void
    {
        $order = self::guestOrders($round)->find($orderId);
        throw_if($order === null, new OrderClaimUnavailable(404, 'เปิดออเดอร์นี้จากเบราว์เซอร์ปัจจุบันไม่ได้'));
        $this->requireClaimWindow($round);
        throw_if($order->customer_user_id !== null, new OrderClaimUnavailable(409, 'ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว'));

        // Keep the proof for the selected order only when sign-in resets browser history.
        $selection = self::selectionFor($member) ?? ['member' => $member?->id, 'orders' => []];
        $selection['orders'][$order->id] = ['round' => $round->id, 'proof' => GuestOrderOwnership::claimProof($order)];
        Session::put(self::SESSION_KEY, $selection);
        Session::forget(self::REVIEW_ROUND_SESSION);
    }

    /** @return Collection<int, Order> */
    public function claimableOrders(TableSession $round): Collection
    {
        return self::guestOrders($round)->whereNull('customer_user_id')->latest('id')->get(['id', 'created_at']);
    }

    private static function guestOrders(TableSession $round): Builder
    {
        return Order::query()->whereBelongsTo($round)->where('source', OrderSource::Qr)
            ->whereNotNull('guest_owner_hash')->where('guest_owner_hash', GuestOrderOwnership::existingHashFor($round));
    }

    public static function guestSelection(): ?array
    {
        return self::selectionFor(null);
    }

    private static function selectionFor(?User $member): ?array
    {
        $selection = Session::get(self::SESSION_KEY);

        if (! $selection || $selection['member'] !== $member?->id) {
            return null;
        }
        if (! empty($selection['orders'])) {
            return $selection;
        }

        // A pending selection from the previous format can be recovered only with its browser proof.
        if (! isset($selection['order'], $selection['round'])) {
            return null;
        }
        $round = TableSession::query()->forTables()->find($selection['round']);
        $order = $round ? self::guestOrders($round)->find($selection['order']) : null;

        return $order ? [
            'member' => $member?->id,
            'orders' => [$order->id => ['round' => $round->id, 'proof' => GuestOrderOwnership::claimProof($order)]],
        ] : null;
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

        return to_route('customer.claim.show', array_key_first($selection['orders']));
    }

    /** @return array{orders: list<Order>, unavailable: array<int, string>} */
    public function pendingOrders(int $id, User $member, bool $withItems = true): array
    {
        $intents = self::selectionFor($member)['orders'] ?? [];
        abort_unless(isset($intents[$id]), 404);

        $rounds = TableSession::query()->forTables()->whereKey(array_unique(array_column($intents, 'round')))->get()->keyBy('id');
        $orders = Order::query()->whereKey(array_keys($intents))->where('source', OrderSource::Qr)
            ->when($withItems, fn ($query) => $query->with('items'))->get()->keyBy('id');
        $available = [];
        $unavailable = [];
        $error = null;

        foreach ($intents as $orderId => $intent) {
            try {
                $available[] = $this->verify($orders->get($orderId), $rounds->get($intent['round']), $intent);
            } catch (OrderClaimUnavailable $exception) {
                $unavailable[$orderId] = $exception->getMessage();
                $error ??= $exception;
            }
        }

        throw_if($available === [] && $error !== null, $error);

        return ['orders' => $available, 'unavailable' => $unavailable];
    }

    private function verify(?Order $order, ?TableSession $round, array $intent): Order
    {
        $proof = $order ? GuestOrderOwnership::claimProof($order) : null;
        throw_unless($proof !== null && $round?->table_id !== null && (int) $order->table_session_id === $round->id
            && hash_equals($proof, $intent['proof']),
            new OrderClaimUnavailable(404, 'เปิดออเดอร์นี้จากเบราว์เซอร์ปัจจุบันไม่ได้'));
        $this->requireClaimWindow($round);
        throw_if($order->customer_user_id !== null, new OrderClaimUnavailable(409, 'ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว'));

        return $order->setRelation('tableSession', $round);
    }

    public function confirm(int $id, User $member): Order
    {
        $selection = self::selectionFor($member);
        $intent = $selection['orders'][$id] ?? null;
        abort_unless($intent !== null, 404);

        $order = DB::transaction(function () use ($id, $member, $intent): Order {
            $round = CheckoutRoundLock::acquire($intent['round']);
            $order = $this->verify(Order::query()->where('source', OrderSource::Qr)->lockForUpdate()->find($id), $round, $intent);
            $updated = Order::query()->whereKey($order->id)->whereNull('customer_user_id')
                ->update(['customer_user_id' => $member->id]);
            throw_unless($updated === 1, new OrderClaimUnavailable(409, 'ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว'));

            return $order;
        }, 5);

        unset($selection['orders'][$id]);
        if ($selection['orders']) {
            Session::put(self::SESSION_KEY, $selection);
        } else {
            Session::forget(self::SESSION_KEY);
        }

        return $order;
    }

    public function nextPendingOrder(User $member): ?int
    {
        $next = array_key_first(self::selectionFor($member)['orders'] ?? []);
        if ($next === null) {
            return null;
        }

        try {
            return $this->pendingOrders($next, $member, withItems: false)['orders'][0]->id;
        } catch (OrderClaimUnavailable) {
            Session::forget(self::SESSION_KEY);
            Session::flash('review_notice', 'ออเดอร์ที่เหลือในรายการที่เลือกไม่สามารถผูกกับบัญชีได้');

            return null;
        }
    }

    private function requireClaimWindow(TableSession $round): void
    {
        if ($round->closed_at !== null && ! $round->isWithinClosedRoundWindow()) {
            throw new OrderClaimUnavailable(409, 'หมดเวลารีวิวแล้ว จึงเก็บออเดอร์นี้เพิ่มไม่ได้');
        }
    }
}
