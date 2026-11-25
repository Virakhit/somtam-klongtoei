<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Reviews\OrderClaim;
use App\Services\Reviews\OrderClaimUnavailable;
use App\Services\TableSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderClaimController extends Controller
{
    public function select(Request $request, string $token, int $order, TableSessionService $sessions, OrderClaim $claim): RedirectResponse
    {
        $member = $request->user();
        abort_if($member && ! $member->can('access-customer-account'), 403);
        $round = $sessions->resolveRoundForReview($token);
        throw_if($round === null, new OrderClaimUnavailable(404, 'รอบโต๊ะนี้ปิดแล้ว หรือ QR ใช้งานไม่ได้'));

        return $claim->select($round, $order, $member);
    }

    public function show(Request $request, int $order, OrderClaim $claim): View
    {
        return view('customer.claim', ['order' => $claim->selectedOrder($order, $request->user())]);
    }

    public function confirm(Request $request, int $order, OrderClaim $claim): RedirectResponse
    {
        $saved = $claim->confirm($order, $request->user());

        return to_route('customer.orders.index', $saved->tableSession->closed_at !== null ? ['round' => $saved->table_session_id] : [])
            ->with('status', 'ผูกออเดอร์กับบัญชีแล้ว');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(OrderClaim::SESSION_KEY);

        return to_route('customer.orders.index');
    }
}
