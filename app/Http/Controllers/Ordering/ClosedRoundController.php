<?php

namespace App\Http\Controllers\Ordering;

use App\Http\Controllers\Controller;
use App\Services\Payments\ClosedRoundReceipt;
use App\Services\Reviews\OrderClaim;
use App\Services\TableSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClosedRoundController extends Controller
{
    public function show(Request $request, string $token, TableSessionService $sessions, OrderClaim $claim, ClosedRoundReceipt $receipts): Response
    {
        $round = $sessions->resolveRoundForReview($token);
        if ($round === null) {
            return response()->view('ordering.table-context', ['tableSession' => null], 404);
        }

        $reviewOpen = $round->isWithinClosedRoundWindow();
        $payment = $round->closed_at === null || $reviewOpen ? $receipts->confirmedPayment($round) : null;
        $waitingForFood = $round->closed_at === null && $payment !== null;
        if ($round->closed_at === null && ! $waitingForFood) {
            return to_route('ordering.orders.create', $token);
        }

        $member = $this->isMember($request);
        $canUseCustomerAccount = $request->user() === null || $member;

        return response()->view('ordering.closed-round', [
            'token' => $token,
            'deadline' => $round->closedRoundDeadline(),
            'reviewOpen' => $reviewOpen,
            'payment' => $payment,
            'waitingForFood' => $waitingForFood,
            'closedWithoutPayment' => $payment === null && $round->unpaidClosure()->exists(),
            'member' => $member,
            'canUseCustomerAccount' => $canUseCustomerAccount,
            'orders' => $reviewOpen && $canUseCustomerAccount ? $claim->claimableOrders($round) : collect(),
        ]);
    }

    public function login(Request $request, string $token, TableSessionService $sessions): RedirectResponse
    {
        $round = $sessions->resolveRoundForReview($token);
        if ($round?->closed_at === null) {
            return to_route('ordering.tables.resolve', $token);
        }

        if ($request->user() !== null) {
            return $this->isMember($request)
                ? to_route('customer.orders.index', ['round' => $round->id])
                : to_route('ordering.orders.thanks', $token);
        }

        $request->session()->forget('customer_qr_menu');
        $request->session()->put(OrderClaim::REVIEW_ROUND_SESSION, $round->id);

        return to_route('customer.login');
    }

    private function isMember(Request $request): bool
    {
        return $request->user()?->can('access-customer-account') ?? false;
    }
}
