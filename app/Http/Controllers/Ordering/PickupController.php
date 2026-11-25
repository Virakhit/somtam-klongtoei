<?php

namespace App\Http\Controllers\Ordering;

use App\Enums\OrderSource;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MenuCatalog;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $request->session()->put(self::LAST_ORDER, $order->id);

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

    public function show(Request $request, int $order): View|JsonResponse
    {
        $secret = $request->session()->get(self::OWNER);
        abort_unless(is_string($secret), 404);

        $pickup = Order::query()->where('source', OrderSource::Pickup->value)
            ->where('guest_owner_hash', hash('sha256', $secret))->findOrFail($order);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $pickup->status->value,
                'label' => $pickup->status->pickupLabel(),
            ]);
        }

        return view('ordering.pickup-status', ['order' => $pickup->load('items')]);
    }

    private function ownerHash(Request $request): string
    {
        return hash('sha256', $request->session()->remember(self::OWNER, fn () => bin2hex(random_bytes(32))));
    }
}
