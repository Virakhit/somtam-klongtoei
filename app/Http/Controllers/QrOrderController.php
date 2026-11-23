<?php

namespace App\Http\Controllers;

use App\Services\MenuCatalog;
use App\Services\OrderService;
use App\Services\TableSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QrOrderController extends Controller
{
    public function create(string $token, TableSessionService $sessions, MenuCatalog $catalog): View
    {
        $session = $sessions->resolveToken($token);
        abort_if($session === null, 404, 'QR นี้ใช้ไม่ได้หรือรอบโต๊ะปิดแล้ว');

        return view('orders.compose', [
            'title' => 'สั่งอาหาร',
            'tableSession' => $session,
            'menu' => $catalog->available()->orderBy('name')->orderBy('id')->get(),
            'requestId' => (string) Str::uuid(),
            'submitUrl' => route('ordering.orders.store', ['token' => $token]),
            'returnUrl' => null,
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
