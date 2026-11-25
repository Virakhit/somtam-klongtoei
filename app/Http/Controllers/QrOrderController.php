<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\GuestOrderOwnership;
use App\Services\MenuCatalog;
use App\Services\OrderService;
use App\Services\Reviews\OrderClaim;
use App\Services\TableSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        if ($session->closed_at !== null) {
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
            'paymentUrl' => route('ordering.payments.show', ['token' => $token], absolute: false),
        ]);
    }

    public function membership(Request $request, string $token, string $action, TableSessionService $sessions): RedirectResponse|Response
    {
        $session = $sessions->resolveToken($token);
        if ($session === null) {
            return response()->view('ordering.table-context', ['tableSession' => null], 404);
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

    public function index(Request $request, string $token, TableSessionService $sessions): Response|View
    {
        $session = $sessions->resolveRoundForReview($token);
        if ($session === null) {
            return response('', 404);
        }
        if ($session->closed_at !== null) {
            return $request->header('X-Order-History-Refresh') === '1'
                ? response('', 409, [self::CLOSED_ROUND_HEADER => $this->thanksPath($token)])
                : to_route('ordering.orders.thanks', $token);
        }

        $orders = Order::query()->whereBelongsTo($session)
            ->where('guest_owner_hash', GuestOrderOwnership::hashFor($session))
            // Calculate the total before limiting the history to recent orders.
            ->select('orders.*')
            ->selectRaw('sum(case when status <> ? then total_satang else 0 end) over () as history_total_satang', [
                OrderStatus::Cancelled->value,
            ])
            ->with('items')->latest('id')->limit(31)->get();

        $recent = $request->session()->get(self::RECENT_ORDER);
        $recentOrderId = null;
        if ($request->header('X-Order-History-Refresh') !== '1' && ($recent['round'] ?? null) === $session->id) {
            $recentOrderId = $recent['id'];
            $request->session()->forget(self::RECENT_ORDER);
        }

        return view('ordering.self-order-history', [
            'recentOrderId' => $recentOrderId,
            'tableSession' => $session,
            'orders' => $orders,
            'historyTotalSatang' => (int) ($orders->first()?->history_total_satang ?? 0),
        ]);
    }

    public function store(Request $request, string $token, OrderService $orders, TableSessionService $sessions): JsonResponse|RedirectResponse
    {
        try {
            $result = $orders->placeFromQr($token, $request->all());
        } catch (HttpExceptionInterface $exception) {
            if (! in_array($exception->getStatusCode(), [404, 409], true) || $sessions->resolveRoundForReview($token)?->closed_at === null) {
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
