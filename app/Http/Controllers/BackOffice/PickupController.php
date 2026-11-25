<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\PickupCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PickupController extends Controller
{
    public function index(Request $request): View
    {
        $finished = $request->query('stage') === 'finished';
        $terminal = [OrderStatus::Served->value, OrderStatus::Cancelled->value];
        $orders = Order::query()->where('source', OrderSource::Pickup->value);
        if ($finished) {
            $orders->whereIn('status', $terminal)->latest('id');
        } else {
            $orders->whereNotIn('status', $terminal)->orderBy('id');
        }

        return view('back-office.pickups.index', [
            'orders' => $orders->paginate(20)->withQueryString(),
            'finished' => $finished,
        ]);
    }

    public function show(Order $order, CheckoutService $checkout): View
    {
        abort_unless($order->isPickup(), 404);
        $order->load(['tableSession', 'items']);
        $payment = Payment::query()->where('table_session_id', $order->table_session_id)
            ->with('confirmer:id,name,username')->first();
        $quote = $order->status === OrderStatus::Ready ? $checkout->quote($order->tableSession) : null;

        return view('back-office.pickups.show', compact('order', 'quote', 'payment'));
    }

    public function confirm(Request $request, Order $order, PickupCheckout $checkout): RedirectResponse
    {
        abort_unless($order->isPickup(), 404);

        try {
            $data = $request->validate([
                'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
                'quote_version' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
                'received_baht' => ['required', 'string', 'regex:/\A[0-9]{1,11}(?:\.[0-9]{1,2})?\z/'],
            ], [
                'payment_method.*' => 'กรุณาเลือกวิธีชำระเงิน',
                'quote_version.*' => 'กรุณาเปิดหน้าสรุปยอดใหม่',
                'received_baht.*' => 'กรุณากรอกจำนวนเงินบาท โดยใช้ทศนิยมได้ไม่เกินสองตำแหน่ง',
            ]);
            [$baht, $fraction] = array_pad(explode('.', $data['received_baht'], 2), 2, '');
            $received = (int) $baht * 100 + (int) str_pad($fraction, 2, '0');
            $checkout->confirm($order, $request->user(), $data['quote_version'], $received, PaymentMethod::from($data['payment_method']));
        } catch (ValidationException $exception) {
            return to_route('back-office.pickups.show', $order)->withErrors($exception->errors())->withInput();
        }

        return to_route('back-office.pickups.show', $order)->with('pickup_notice', 'บันทึกรับชำระและส่งมอบอาหารแล้ว');
    }
}
