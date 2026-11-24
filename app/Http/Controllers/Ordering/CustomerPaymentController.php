<?php

namespace App\Http\Controllers\Ordering;

use App\Http\Controllers\Controller;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\ShopPaymentQr;
use App\Services\Promotions\PromotionService;
use App\Services\TableSessionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CustomerPaymentController extends Controller
{
    private const TOKEN_HEADERS = ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];

    private const INVALID_ROUND = 'QR นี้ใช้ไม่ได้หรือรอบโต๊ะปิดแล้ว';

    public function __construct(
        private TableSessionService $sessions,
        private CheckoutService $checkout,
    ) {}

    public function show(string $token, ShopPaymentQr $qr, PromotionService $promotions): Response
    {
        $session = $this->sessions->resolveToken($token);
        abort_if($session === null, 404, self::INVALID_ROUND, self::TOKEN_HEADERS);

        $quote = $this->checkout->quote($session, withOrders: true);
        abort_if($quote === null, 404, self::INVALID_ROUND, self::TOKEN_HEADERS);

        return response()->view('ordering.payments.show', [
            'token' => $token,
            'tableName' => $session->table->name,
            'quote' => $quote,
            'qrUrl' => $qr->url(),
            'promotions' => $quote->orderCount > 0 ? $promotions->available($quote->subtotalSatang) : collect(),
        ], headers: self::TOKEN_HEADERS);
    }

    public function selectPromotion(Request $request, string $token): Response
    {
        $session = $this->sessions->resolveToken($token);
        abort_if($session === null, 404, self::INVALID_ROUND, self::TOKEN_HEADERS);

        $redirect = redirect()->route('ordering.payments.show', $token, 303)->withHeaders(self::TOKEN_HEADERS);

        try {
            $input = $request->validate(['promotion_id' => ['present', 'nullable', 'integer', 'min:1']], [
                'promotion_id.*' => 'กรุณาเลือกโปรโมชันจากรายการ',
            ]);
            $promotionId = $input['promotion_id'] === null ? null : (int) $input['promotion_id'];

            $this->checkout->selectPromotion($session, $promotionId);
        } catch (ValidationException $exception) {
            return $redirect->withErrors($exception->errors());
        } catch (NotFoundHttpException) {
            abort(404, self::INVALID_ROUND, self::TOKEN_HEADERS);
        }

        return $redirect;
    }
}
