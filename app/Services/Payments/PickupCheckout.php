<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PickupCheckout
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function confirm(Order $order, User $staff, string $version, int $receivedSatang, PaymentMethod $method): Payment
    {
        abort_unless($order->isPickup(), 404);

        return DB::transaction(function () use ($order, $staff, $version, $receivedSatang, $method): Payment {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('table_sessions')->where('id', $order->table_session_id)->update(['id' => DB::raw('id')]);
            }

            $session = TableSession::query()->forPickup()->lockForUpdate()->findOrFail($order->table_session_id);
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($session->closed_at !== null) {
                throw ValidationException::withMessages(['checkout' => 'ออเดอร์นี้บันทึกชำระเงินแล้ว']);
            }
            if ($current->status !== OrderStatus::Ready) {
                throw ValidationException::withMessages(['checkout' => 'รับชำระและส่งมอบได้เมื่อออเดอร์พร้อมรับ']);
            }

            $payment = $this->checkout->confirm($session, $staff, $version, $receivedSatang, $method);
            $current->status = OrderStatus::Served;
            $current->save();

            return $payment;
        }, 5);
    }
}
