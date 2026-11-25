<?php

namespace App\Http\Controllers\Ordering;

use App\Http\Controllers\Controller;
use App\Services\TableServiceCalls;
use App\Services\TableSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TableServiceCallController extends Controller
{
    public function show(string $token, TableSessionService $rounds, TableServiceCalls $calls): JsonResponse
    {
        $round = $rounds->resolveRoundForReview($token);
        if ($round === null) {
            return response()->json(['message' => 'ไม่พบรอบโต๊ะ กรุณาสแกน QR ที่โต๊ะอีกครั้ง'], 404);
        }
        if ($round->closed_at !== null) {
            return $this->closed($token);
        }

        return response()->json($calls->status($round->id));
    }

    public function store(Request $request, string $token, TableSessionService $rounds, TableServiceCalls $calls): Response
    {
        $round = $rounds->resolveRoundForReview($token);
        if ($round === null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'ไม่พบรอบโต๊ะ กรุณาสแกน QR ที่โต๊ะอีกครั้ง'], 404)
                : response()->view('ordering.table-context', ['tableSession' => null], 404);
        }
        if ($round->closed_at !== null) {
            return $request->expectsJson() ? $this->closed($token) : to_route('ordering.orders.thanks', $token);
        }

        $input = $request->validate(['after' => ['nullable', 'integer', 'min:1']]);
        $after = isset($input['after']) ? (int) $input['after'] : null;
        $status = $calls->request($round->id, $after);
        if ($status === null) {
            return $request->expectsJson() ? $this->closed($token) : to_route('ordering.orders.thanks', $token);
        }

        return $request->expectsJson() ? response()->json($status) : $this->returnToOrder($request, $token);
    }

    private function returnToOrder(Request $request, string $token): RedirectResponse
    {
        return to_route($request->input('from') === 'orders' ? 'ordering.orders.index' : 'ordering.orders.create', $token);
    }

    private function closed(string $token): JsonResponse
    {
        return response()->json([
            'state' => 'closed',
            'return_url' => route('ordering.orders.thanks', $token, absolute: false),
        ], 409);
    }
}
