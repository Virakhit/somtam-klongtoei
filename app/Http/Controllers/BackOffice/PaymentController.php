<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\TableSession;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request, CheckoutService $checkout, ShopPaymentQr $qr): View
    {
        abort_unless($request->user()->canAny(['access-shop', 'access-admin', 'access-employee']), 403);

        $rounds = TableSession::query()->open()->with('table')->orderBy('id')->get();
        $selected = $request->filled('session') ? $rounds->find($request->integer('session')) : $rounds->first();

        return view('back-office.payments.index', [
            'rounds' => $rounds,
            'selected' => $selected,
            'quote' => $selected ? $checkout->quote($selected) : null,
            'qrUrl' => $qr->url(),
            'recentPayments' => Payment::query()->with(['tableSession.table', 'confirmer'])
                ->orderByDesc('confirmed_at')->orderByDesc('id')->limit(15)->get(),
        ]);
    }

    public function confirm(Request $request, string $tableSession, CheckoutService $checkout): RedirectResponse
    {
        abort_unless($request->user()->canAny(['access-shop', 'access-admin', 'access-employee']), 403);

        $roundId = filter_var($tableSession, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($roundId === false, 404);
        $round = TableSession::query()->findOrFail($roundId);
        $redirect = redirect()->route('back-office.payments.index', ['session' => $round->getKey()]);

        try {
            $input = $request->validate([
                'quote_version' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
                'received_baht' => ['required', 'string', 'regex:/\A[0-9]{1,11}(?:\.[0-9]{1,2})?\z/'],
            ], [
                'quote_version.*' => 'กรุณาเปิดสรุปยอดของรอบนี้ใหม่ก่อนยืนยัน',
                'received_baht.*' => 'กรุณากรอกจำนวนเงินบาทโดยใช้ทศนิยมไม่เกิน 2 ตำแหน่ง',
            ]);

            [$baht, $fraction] = array_pad(explode('.', $input['received_baht'], 2), 2, '');
            $receivedSatang = (int) $baht * 100 + (int) str_pad($fraction, 2, '0');

            $checkout->confirm($round, $request->user(), $input['quote_version'], $receivedSatang);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
            if (isset($errors['quote_version'])) {
                $errors['checkout'] = $errors['quote_version'];
                unset($errors['quote_version']);
            }

            return $redirect->withErrors($errors);
        }

        return $redirect->with('payment_status', 'บันทึกการยืนยันยอดและปิดรอบโต๊ะแล้ว');
    }
}
