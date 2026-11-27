<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TableSession;
use App\Services\GuestOrderOwnership;
use App\Services\MenuCatalog;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\Promotions\PromotionService;
use App\Services\Reviews\OrderClaim;
use App\Services\TableSessionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class QrOrderController extends Controller
{
    private const RECENT_ORDER = 'recent_qr_order';

    private const CLOSED_ROUND_HEADER = 'X-Order-Round-Closed';

    public function create(string $token, TableSessionService $sessions, MenuCatalog $catalog): Response
    {
        $session = $sessions->resolveRoundForReview($token);
        if ($session === null) {
            return response()->view('ordering.table-context', ['tableSession' => null], 404);
        }

        if (! $session->acceptsOrders()) {
            return to_route('ordering.orders.thanks', $token);
        }

        session()->forget('customer_qr_menu');
        $returnedMembership = session()->get('customer_qr_menu_return');

        // Persist the guest proof with the menu, before the first order can be submitted or retried.
        $attemptScope = hash('sha256', GuestOrderOwnership::hashFor($session));
        $menu = $catalog->available()->orderBy('name')->orderBy('id')->get();

        return response()->view('ordering.self-order', [
            'tableSession' => $session,
            'attemptScope' => $attemptScope,
            'previousDraftScope' => ($returnedMembership['token'] ?? null) === $token ? $returnedMembership['draft_scope'] : null,
            'menu' => $menu,
            'categories' => $menu->groupBy(fn ($item) => $item->category ?? '')
                ->sortKeysUsing(fn ($a, $b) => ((string) $a === '') <=> ((string) $b === '') ?: strnatcasecmp((string) $a, (string) $b)),
            'requestId' => (string) Str::uuid(),
            'submitUrl' => route('ordering.orders.store', ['token' => $token], absolute: false),
            'ordersUrl' => route('ordering.orders.index', ['token' => $token], absolute: false),
        ]);
    }

    public function membership(Request $request, string $token, string $action, TableSessionService $sessions): RedirectResponse|Response
    {
        $session = $sessions->resolveToken($token);
        if ($session === null) {
            return response()->view('ordering.table-context', ['tableSession' => null], 404);
        }
        if (! $session->acceptsOrders()) {
            return to_route('ordering.orders.thanks', $token);
        }

        $guestHash = GuestOrderOwnership::hashFor($session);
        $hasOrders = Order::query()->whereBelongsTo($session)
            ->where('guest_owner_hash', $guestHash)
            ->whereNull('customer_user_id')
            ->exists();

        if ($hasOrders) {
            return to_route('ordering.orders.index', $token)->with('membership_order_notice', true);
        }

        $request->session()->put('customer_qr_menu', ['token' => $token, 'draft_scope' => hash('sha256', $guestHash)]);
        $request->session()->forget(OrderClaim::REVIEW_ROUND_SESSION);

        return to_route('customer.'.$action);
    }

    public function index(Request $request, string $token, TableSessionService $sessions, CheckoutService $checkout, PromotionService $promotions): Response|View
    {
        $session = $sessions->resolveRoundForReview($token);
        if ($session === null) {
            return response('', 404);
        }
        $history = $session->closed_at === null ? DB::transaction(function () use ($session, $checkout, $promotions): ?array {
            // Keep the round's shared checkout lock while reading the guest's rows and their totals.
            $quote = $checkout->quote($session);
            if ($quote === null) {
                return null;
            }

            return [
                'orders' => $this->historyOrders($session),
                'availablePromotions' => $quote->orderCount > 0 ? $promotions->available($quote->subtotalSatang) : collect(),
                'selectedPromotionId' => $quote->promotionId,
                'selectedPromotionName' => $quote->promotionName,
                'promotionDiscountSatang' => $quote->discountSatang,
            ];
        }, 5) : null;

        if ($history === null) {
            return $request->header('X-Order-History-Refresh') === '1'
                ? response('', 409, [self::CLOSED_ROUND_HEADER => $this->thanksPath($token)])
                : to_route('ordering.orders.thanks', $token);
        }

        $recent = $request->session()->get(self::RECENT_ORDER);
        $recentOrderId = null;
        if ($request->header('X-Order-History-Refresh') !== '1' && ($recent['round'] ?? null) === $session->id) {
            $recentOrderId = $recent['id'];
            $request->session()->forget(self::RECENT_ORDER);
        }

        return view('ordering.self-order-history', $history + [
            'recentOrderId' => $recentOrderId,
            'tableSession' => $session,
            'historyTotalSatang' => (int) ($history['orders']->first()?->history_total_satang ?? 0),
        ]);
    }

    /** @return Collection<int, Order> */
    private function historyOrders(TableSession $session): Collection
    {
        $guestOrders = Order::query()->whereBelongsTo($session)
            ->where('guest_owner_hash', GuestOrderOwnership::hashFor($session));
        $adjustments = OrderItem::query()->whereIn('order_id', (clone $guestOrders)->select('orders.id'))
            ->where('cancelled_quantity', '>', 0)
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(unit_price_satang * cancelled_quantity) AS cancelled_satang');

        return $guestOrders->leftJoinSub($adjustments, 'item_adjustments', 'item_adjustments.order_id', '=', 'orders.id')
            ->select('orders.*')
            ->selectRaw('orders.total_satang - COALESCE(item_adjustments.cancelled_satang, 0) AS history_order_satang')
            // Calculate the total before limiting the history to recent orders.
            ->selectRaw('SUM(CASE WHEN orders.status <> ? THEN orders.total_satang - COALESCE(item_adjustments.cancelled_satang, 0) ELSE 0 END) OVER () AS history_total_satang', [
                OrderStatus::Cancelled->value,
            ])
            ->with('items')->latest('orders.id')->limit(31)->get();
    }

    public function store(Request $request, string $token, OrderService $orders, TableSessionService $sessions): JsonResponse|RedirectResponse
    {
        try {
            $result = $orders->placeFromQr($token, $request->all());
        } catch (HttpExceptionInterface $exception) {
            if (! in_array($exception->getStatusCode(), [404, 409], true) || $sessions->resolveRoundForReview($token)?->acceptsOrders() !== false) {
                throw $exception;
            }

            if (! $request->expectsJson()) {
                return to_route('ordering.orders.thanks', $token);
            }

            throw new HttpException($exception->getStatusCode(), $exception->getMessage(), $exception, [self::CLOSED_ROUND_HEADER => $this->thanksPath($token)] + $exception->getHeaders());
        }
        $order = $result['order'];
        $request->session()->put(self::RECENT_ORDER, ['round' => (int) $order->table_session_id, 'id' => $order->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $order->id,
                'total_satang' => $order->total_satang,
                'replayed' => $result['replayed'],
            ], $result['replayed'] ? 200 : 201);
        }

        return to_route('ordering.orders.index', ['token' => $token]);
    }

    private function thanksPath(string $token): string
    {
        return route('ordering.orders.thanks', $token, absolute: false);
    }
}
