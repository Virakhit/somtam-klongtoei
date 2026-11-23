<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class KitchenController extends Controller
{
    private const CACHE_HEADERS = ['Cache-Control' => 'private, no-store'];

    public function index(): Response
    {
        return response()->view('back-office.kitchen.index', ['lanes' => $this->lanes()], headers: self::CACHE_HEADERS);
    }

    public function snapshot(): JsonResponse
    {
        return response()->json([
            'html' => view('back-office.kitchen.board', ['lanes' => $this->lanes()])->render(),
        ], headers: self::CACHE_HEADERS);
    }

    private function lanes(): array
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
            ->with([
                'tableSession:id,table_id',
                'tableSession.table:id,name',
                'items' => fn ($query) => $query->select('id', 'order_id', 'menu_item_name', 'quantity', 'options_snapshot')->orderBy('id'),
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'table_session_id', 'source', 'status', 'created_at'])
            ->groupBy(fn (Order $order) => $order->status->value);

        return array_map(fn (array $stage) => [
            'status' => $stage[0],
            'action' => $stage[1],
            'orders' => $orders->get($stage[0]->value, collect()),
        ], $stages);
    }
}
