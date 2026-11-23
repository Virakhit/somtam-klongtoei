<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\GuestOrderOwnership;
use App\Services\MenuCatalog;
use App\Services\OrderService;
use App\Services\TableSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class QrOrderController extends Controller
{
    public function create(string $token, TableSessionService $sessions, MenuCatalog $catalog): Response
    {
        $session = $sessions->resolveToken($token);
        if ($session === null) {
            return response()->view('ordering.table-context', ['tableSession' => null], 404);
        }

        // Persist the guest proof with the menu, before the first order can be submitted or retried.
        $attemptScope = hash('sha256', GuestOrderOwnership::hashFor($session));
        $menu = $catalog->available()->orderBy('name')->orderBy('id')->get();

        return response()->view('ordering.self-order', [
            'tableSession' => $session,
            'attemptScope' => $attemptScope,
            'menu' => $menu,
            'categories' => $menu->groupBy(fn ($item) => $item->category ?? '')
                ->sortKeysUsing(fn ($a, $b) => ((string) $a === '') <=> ((string) $b === '') ?: strnatcasecmp((string) $a, (string) $b)),
            'requestId' => (string) Str::uuid(),
            'submitUrl' => route('ordering.orders.store', ['token' => $token], absolute: false),
            'ordersUrl' => route('ordering.orders.index', ['token' => $token], absolute: false),
            'paymentUrl' => route('ordering.payments.show', ['token' => $token], absolute: false),
        ]);
    }

    public function index(string $token, TableSessionService $sessions): Response|View
    {
        $session = $sessions->resolveToken($token);
        if ($session === null) {
            return response('', 404);
        }

        return view('ordering.self-order-history', [
            'orders' => Order::query()->whereBelongsTo($session)
                ->where('guest_owner_hash', GuestOrderOwnership::hashFor($session))
                ->with('items')->latest('id')->limit(31)->get(),
        ]);
    }

    public function store(Request $request, string $token, OrderService $orders): JsonResponse|RedirectResponse
    {
        $result = $orders->placeFromQr($token, $request->all());
        $order = $result['order'];

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $order->id,
                'total_satang' => $order->total_satang,
                'replayed' => $result['replayed'],
            ], $result['replayed'] ? 200 : 201);
        }

        return to_route('ordering.orders.create', ['token' => $token])->with('order_notice', 'ส่งออเดอร์ #'.$order->id.' แล้ว');
    }
}
