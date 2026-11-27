<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\StockShortageMode;
use App\Models\Order;
use App\Models\ShopSetting;
use App\Models\TableSession;
use App\Services\InventoryService;
use App\Services\MenuCatalog;
use App\Services\OrderService;
use App\Services\PendingOrderNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BackOfficeOrderController extends Controller
{
    public function index(Request $request, OrderService $orders, PendingOrderNotifications $notifications, InventoryService $inventory): View
    {
        $rounds = TableSession::query()->forTables()->with('table')->withExists('payment')->orderByDesc('id');
        $sessionId = $request->integer('table_session_id');
        $session = $sessionId
            ? (clone $rounds)->findOrFail($sessionId)
            : ((clone $rounds)->open()->first() ?? (clone $rounds)->first());
        $focusedOrder = $request->integer('new_order');
        $queue = $session === null ? null : Order::query()
            ->where('table_session_id', $session->id)
            ->with(['items', 'placedBy:id,name,username'])
            ->when($focusedOrder > 0, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$focusedOrder]))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [OrderStatus::Pending->value])
            ->orderByDesc('id')
            ->paginate(15, pageName: 'orders_page')->withQueryString();

        return view('back-office.orders.index', [
            'rounds' => $rounds->paginate(12, pageName: 'rounds_page')->withQueryString(),
            'selectedRound' => $session,
            'orders' => $queue,
            'stockShortages' => $queue === null || $session->closed_at !== null ? [] : $inventory->shortagesForOrders($queue->getCollection()),
            'automaticStockPause' => ShopSetting::stockShortageMode() === StockShortageMode::PauseSales,
            'subtotalSatang' => $session === null ? 0 : $orders->subtotalSatang($session->id),
            'notification' => $notifications->summary(),
        ]);
    }

    public function notifications(PendingOrderNotifications $notifications): JsonResponse
    {
        return response()->json($notifications->summary(), headers: ['Cache-Control' => 'private, no-store']);
    }

    public function create(TableSession $tableSession, MenuCatalog $catalog): View
    {
        abort_if($tableSession->isPickup(), 404);
        abort_if($tableSession->closed_at !== null, 409, 'รอบโต๊ะนี้ปิดแล้ว');
        abort_if($tableSession->hasPayment(), 409, 'รอบโต๊ะนี้รับชำระแล้ว');

        return view('orders.compose', [
            'title' => 'Mobile POS',
            'tableSession' => $tableSession->load('table'),
            'menu' => $catalog->available()->orderBy('name')->orderBy('id')->get(),
            'requestId' => (string) Str::uuid(),
            'submitUrl' => route('back-office.orders.store', $tableSession),
            'returnUrl' => route('back-office.orders.index', ['table_session_id' => $tableSession->id]),
        ]);
    }

    public function store(Request $request, TableSession $tableSession, OrderService $orders): JsonResponse|RedirectResponse
    {
        $result = $orders->placeForStaff($tableSession, $request->user(), $request->all());
        $order = $result['order'];

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $order->id,
                'total_satang' => $order->total_satang,
                'replayed' => $result['replayed'],
            ], $result['replayed'] ? 200 : 201);
        }

        return to_route('back-office.orders.index', ['table_session_id' => $tableSession->id])
            ->with('order_notice', 'ส่งออเดอร์ #'.$order->id.' แล้ว');
    }

    public function update(Request $request, Order $order, OrderService $orders): JsonResponse|RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)->except([OrderStatus::Pending, OrderStatus::Cancelled])],
        ]);

        $target = OrderStatus::from($request->input('status'));
        $changed = $orders->advance($order, $target, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['changed' => $changed]);
        }

        $notice = $order->isPickup()
            ? $order->pickupNumber().' '.$target->pickupLabel()
            : 'ออเดอร์ #'.$order->id.' '.$target->label();

        return $this->backToOrder($order)->with('order_notice', $notice);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $orders->cancel($order, $request->user());

        return $this->backToOrder($order)->with('order_notice', 'ยกเลิกออเดอร์ #'.$order->id.' แล้ว');
    }

    private function backToOrder(Order $order): RedirectResponse
    {
        return $order->isPickup()
            ? to_route('back-office.pickups.show', $order)
            : to_route('back-office.orders.index', ['table_session_id' => $order->table_session_id]);
    }
}
