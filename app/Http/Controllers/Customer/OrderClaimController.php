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

        $claim->select($round, $order, $member);

        if ($member) {
            return to_route('customer.claim.show', $order);
        }

        return $request->boolean('continue_selecting')
            ? to_route($round->closed_at === null ? 'ordering.orders.index' : 'ordering.orders.thanks', $token)
            : to_route('customer.login');
    }

    public function show(Request $request, int $order, OrderClaim $claim): View
    {
        return view('customer.claim', $claim->pendingOrders($order, $request->user()));
    }

    public function confirm(Request $request, int $order, OrderClaim $claim): RedirectResponse
    {
        $saved = $claim->confirm($order, $request->user());
        $next = $claim->nextPendingOrder($request->user());

        if ($next !== null) {
            return to_route('customer.claim.show', $next)->with('status', 'ผูกออเดอร์ #'.$saved->id.' กับบัญชีแล้ว');
        }

        return to_route('customer.orders.index', $saved->tableSession->closed_at !== null ? ['round' => $saved->table_session_id] : [])
            ->with('status', 'ผูกออเดอร์กับบัญชีแล้ว');
    }

    public function cancel(Request $request): RedirectResponse
    {
        abort_if($request->user() && ! $request->user()->can('access-customer-account'), 403);
        $request->session()->forget(OrderClaim::SESSION_KEY);

        return to_route($request->user() ? 'customer.orders.index' : 'customer.login');
    }
}
