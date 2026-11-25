<?php

namespace App\Http\Controllers\Ordering;

use App\Http\Controllers\Controller;
use App\Services\Payments\CheckoutService;
use App\Services\TableSessionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderPromotionController extends Controller
{
    private const TOKEN_HEADERS = ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];

    private const INVALID_ROUND = 'QR นี้ใช้ไม่ได้หรือรอบโต๊ะปิดแล้ว';

    public function __construct(
        private TableSessionService $sessions,
        private CheckoutService $checkout,
    ) {}

    public function redirectLegacyPayment(string $token): Response
    {
        $session = $this->sessions->resolveRoundForReview($token);
        abort_if($session === null, 404, self::INVALID_ROUND, self::TOKEN_HEADERS);

        return to_route($session->closed_at === null ? 'ordering.orders.index' : 'ordering.orders.thanks', $token,
            headers: self::TOKEN_HEADERS);
    }

    public function selectPromotion(Request $request, string $token): Response
    {
        $session = $this->sessions->resolveToken($token);
        abort_if($session === null, 404, self::INVALID_ROUND, self::TOKEN_HEADERS);

        $redirect = redirect()->route('ordering.orders.index', $token, 303)->withHeaders(self::TOKEN_HEADERS);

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
