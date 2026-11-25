<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\OrderItemCancellation;
use App\Models\Payment;
use App\Models\ShopPaymentSetting;
use App\Models\TableSession;
use App\Services\Payments\CheckoutQuote;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request, CheckoutService $checkout, ShopPaymentQr $qr): View
    {
        abort_unless($request->user()->canAny(['access-shop', 'access-admin', 'access-employee']), 403);

        $rounds = TableSession::query()->forTables()->open()->with('table')->orderBy('id')->get();
        $sessionId = $request->filled('session') ? $request->integer('session') : null;
        $selected = $sessionId === null ? $rounds->first() : $rounds->find($sessionId);
        $quote = $selected ? $checkout->quote($selected, withOrders: true) : null;
        $quote?->orders?->load('placedBy:id,name,username');

        $payments = Payment::query()->whereHas('tableSession', fn ($session) => $session->forTables())
            ->with(['tableSession.table', 'confirmer:id,name,username']);
        $recentPayments = (clone $payments)->orderByDesc('confirmed_at')->orderByDesc('id')->limit(15)->get();
        $shownPayment = $sessionId !== null && $quote === null
            ? ($recentPayments->firstWhere('table_session_id', $sessionId) ?? $payments->where('table_session_id', $sessionId)->first())
            : null;

        $paymentSettings = ShopPaymentSetting::current();

        return view('back-office.payments.index', [
            'rounds' => $rounds,
            'selected' => $selected,
            'method' => $request->query('method') === 'cash' ? PaymentMethod::Cash : PaymentMethod::Qr,
            'quote' => $quote,
            'qrUrl' => $qr->url($paymentSettings),
            'paymentSettings' => $paymentSettings,
            'recentPayments' => $recentPayments,
            'shownPayment' => $shownPayment,
            'shownCancellations' => $shownPayment ? OrderItemCancellation::query()
                ->where('table_session_id', $shownPayment->table_session_id)->with('orderItem')->latest('id')->get() : collect(),
        ]);
    }

    public function confirm(Request $request, string $tableSession, CheckoutService $checkout): RedirectResponse
    {
        abort_unless($request->user()->canAny(['access-shop', 'access-admin', 'access-employee']), 403);

        $roundId = filter_var($tableSession, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($roundId === false, 404);
        $round = TableSession::query()->forTables()->findOrFail($roundId);
        $parameters = ['session' => $round->getKey()];
        if ($request->input('payment_method') === PaymentMethod::Cash->value) {
            $parameters['method'] = PaymentMethod::Cash->value;
        }
        $redirect = redirect()->route('back-office.payments.index', $parameters);

        try {
            $input = $request->validate([
                'payment_method' => ['sometimes', 'required', 'string', Rule::enum(PaymentMethod::class)],
                'quote_version' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
                'received_baht' => ['required', 'string', 'regex:/\A[0-9]{1,11}(?:\.[0-9]{1,2})?\z/'],
            ], [
                'payment_method.*' => 'กรุณาเลือกวิธีชำระเงินอีกครั้ง',
                'quote_version.*' => 'กรุณาเปิดสรุปยอดของรอบนี้ใหม่ก่อนยืนยัน',
                'received_baht.*' => 'กรุณากรอกจำนวนเงินบาทโดยใช้ทศนิยมไม่เกิน 2 ตำแหน่ง',
            ]);

            [$baht, $fraction] = array_pad(explode('.', $input['received_baht'], 2), 2, '');
            $receivedSatang = (int) $baht * 100 + (int) str_pad($fraction, 2, '0');

            $method = PaymentMethod::from($input['payment_method'] ?? PaymentMethod::Qr->value);
            $payment = $checkout->confirm($round, $request->user(), $input['quote_version'], $receivedSatang, $method);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
            if (isset($errors['quote_version'])) {
                $errors['checkout'] = $errors['quote_version'];
                unset($errors['quote_version']);
            }

            return $redirect->withErrors($errors);
        }

        $message = 'บันทึกการยืนยันยอดและปิดรอบโต๊ะแล้ว';
        if ($payment->payment_method === PaymentMethod::Cash) {
            $message .= ' · เงินทอน '.CheckoutQuote::baht($payment->cash_received_satang - $payment->net_satang).' บาท';
        }

        return $redirect->with('payment_status', $message);
    }
}
