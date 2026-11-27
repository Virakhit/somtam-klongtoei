<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\OrderStatus;
use App\Enums\StockShortageMode;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShopSetting;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class KitchenController extends Controller
{
    private const CACHE_HEADERS = ['Cache-Control' => 'private, no-store'];

    public function __construct(private readonly InventoryService $inventory) {}

    public function index(): Response
    {
        return response()->view('back-office.kitchen.index', $this->boardData(), headers: self::CACHE_HEADERS);
    }

    public function snapshot(): JsonResponse
    {
        return response()->json([
            'html' => view('back-office.kitchen.board', $this->boardData())->render(),
        ], headers: self::CACHE_HEADERS);
    }

    private function boardData(): array
    {
        $stages = [
            [OrderStatus::Pending, 'รับออเดอร์'],
            [OrderStatus::Accepted, 'เริ่มทำ'],
            [OrderStatus::Preparing, 'ทำเสร็จ พร้อมเสิร์ฟ'],
            [OrderStatus::Ready, 'ยืนยันว่าเสิร์ฟแล้ว'],
        ];

        $orders = Order::query()
            ->whereIn('status', array_column($stages, 0))
            ->whereHas('tableSession', fn ($query) => $query->open())
            ->whereHas('items', fn ($query) => $query->needsPreparation())
            ->with([
                'tableSession:id,table_id',
                'tableSession.table:id,name',
                'items' => fn ($query) => $query
                    ->select('id', 'order_id', 'menu_item_id', 'menu_item_name', 'quantity', 'preparation_cancelled_quantity', 'options_snapshot')
                    ->needsPreparation()->orderBy('id'),
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'table_session_id', 'source', 'status', 'created_at']);
        $byStatus = $orders->groupBy(fn (Order $order) => $order->status->value);

        return [
            'lanes' => array_map(fn (array $stage) => [
                'status' => $stage[0],
                'action' => $stage[1],
                'orders' => $byStatus->get($stage[0]->value, collect()),
            ], $stages),
            'stockShortages' => $this->inventory->shortagesForOrders($orders),
            'automaticStockPause' => ShopSetting::stockShortageMode() === StockShortageMode::PauseSales,
        ];
    }
}
