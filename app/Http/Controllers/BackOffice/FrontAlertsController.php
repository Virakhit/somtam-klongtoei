<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\TableServiceCall;
use App\Services\PendingOrderNotifications;
use App\Services\TableServiceCalls;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FrontAlertsController extends Controller
{
    public function index(PendingOrderNotifications $orders, TableServiceCalls $calls): JsonResponse
    {
        return response()->json([
            'orders' => $orders->feed(),
            'calls' => $calls->pending(),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function acknowledge(Request $request, TableServiceCall $call, TableServiceCalls $calls): JsonResponse
    {
        return response()->json([
            'acknowledged' => $calls->acknowledge($call, $request->user()),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }
}
