<?php

namespace App\Http\Controllers\Ordering;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\MenuCatalog;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PickupController extends Controller
{
    private const OWNER = 'pickup_owner_secret';

    private const LAST_ORDER = 'pickup_last_order';

    public function index(Request $request, MenuCatalog $catalog): View
    {
        $owner = $this->ownerHash($request);
        $menu = $catalog->available()->orderBy('name')->orderBy('id')->get();
        $lastOrder = $request->session()->get(self::LAST_ORDER);

        return view('ordering.self-order', [
            'pickup' => true,
            'attemptScope' => hash('sha256', $owner),
            'previousDraftScope' => null,
            'menu' => $menu,
            'categories' => $menu->groupBy(fn ($item) => $item->category ?? '')
                ->sortKeysUsing(fn ($a, $b) => ((string) $a === '') <=> ((string) $b === '') ?: strnatcasecmp((string) $a, (string) $b)),
            'requestId' => (string) Str::uuid(),
            'submitUrl' => route('takeaway.store', absolute: false),
            'ordersUrl' => $lastOrder ? route('takeaway.show', $lastOrder, absolute: false) : null,
        ]);
    }

    public function store(Request $request, OrderService $orders): JsonResponse|RedirectResponse
    {
        $result = $orders->placeForPickup($this->ownerHash($request), $request->all());
        $order = $result['order'];

        if (! $result['replayed']) {
            $request->session()->put(self::LAST_ORDER, $order->id);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $order->id,
                'total_satang' => $order->total_satang,
                'replayed' => $result['replayed'],
                'status_url' => route('takeaway.show', $order, absolute: false),
            ], $result['replayed'] ? 200 : 201);
        }

        return to_route('takeaway.show', $order);
    }

    public function show(Request $request, int $order, CheckoutService $checkout): View|JsonResponse
    {
        $secret = $request->session()->get(self::OWNER);
        abort_unless(is_string($secret), 404);

        $pickup = Order::query()->where('source', OrderSource::Pickup->value)
            ->where('guest_owner_hash', hash('sha256', $secret))->findOrFail($order);

        // Keep the item amounts, net total and handoff state on the same checkout snapshot.
        $totalSatang = DB::transaction(function () use ($pickup, $checkout): ?int {
            $round = $pickup->tableSession()->sharedLock()->firstOrFail();
            $pickup->refresh()->load('items');
            if ($pickup->status === OrderStatus::Cancelled) {
                return null;
            }

            return $checkout->quote($round)?->netSatang()
                ?? $round->payment()->value('net_satang')
                ?? $pickup->chargedTotalSatang();
        }, 5);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $pickup->status->value,
                'label' => $pickup->status->pickupLabel(),
                'total_satang' => $totalSatang,
                'items' => $pickup->items->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'charged_quantity' => $item->chargedQuantity(),
                    'cancelled_quantity' => $item->cancelled_quantity,
                    'charged_total_satang' => $item->chargedTotalSatang(),
                ]),
            ]);
        }

        return view('ordering.pickup-status', ['order' => $pickup, 'totalSatang' => $totalSatang]);
    }

    private function ownerHash(Request $request): string
    {
        return hash('sha256', $request->session()->remember(self::OWNER, fn () => bin2hex(random_bytes(32))));
    }
}
