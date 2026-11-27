<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\OrderItemCancellationReason;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockShortageMode;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItemCancellation;
use App\Models\ShopPaymentSetting;
use App\Models\ShopSetting;
use App\Services\InventoryService;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\OrderItemCancellationService;
use App\Services\Payments\PickupCheckout;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

    public function show(Order $order, CheckoutService $checkout, ShopPaymentQr $qr, InventoryService $inventory): View
    {
        abort_unless($order->isPickup(), 404);
        [$quote, $payment, $cancellations] = DB::transaction(function () use ($order, $checkout): array {
            $round = $order->tableSession()->sharedLock()->firstOrFail();
            $order->refresh()->load('items');
            $quote = $order->status === OrderStatus::Ready ? $checkout->quote($round) : null;
            $payment = $round->payment()->with('confirmer:id,name,username')->first();
            $cancellations = OrderItemCancellation::query()->where('table_session_id', $round->id)
                ->with('orderItem')->latest('id')->get();

            return [$quote, $payment, $cancellations];
        }, 5);
        $paymentSettings = $quote ? ShopPaymentSetting::current() : null;
        $qrUrl = $paymentSettings ? $qr->url($paymentSettings) : null;

        return view('back-office.pickups.show', compact('order', 'quote', 'payment', 'cancellations', 'paymentSettings', 'qrUrl') + [
            'shortages' => $inventory->shortagesForOrders(collect([$order]))[$order->id] ?? [],
            'automaticStockPause' => ShopSetting::stockShortageMode() === StockShortageMode::PauseSales,
        ]);
    }

    public function previewCancellation(Request $request, Order $order, string $item, OrderItemCancellationService $cancellations): RedirectResponse|View
    {
        return $this->handleCancellation($request, $order, $item, $cancellations, preview: true);
    }

    public function storeCancellation(Request $request, Order $order, string $item, OrderItemCancellationService $cancellations): RedirectResponse
    {
        return $this->handleCancellation($request, $order, $item, $cancellations, preview: false);
    }

    private function handleCancellation(
        Request $request, Order $order, string $item, OrderItemCancellationService $cancellations, bool $preview,
    ): RedirectResponse|View {
        abort_unless($order->isPickup(), 404);
        $itemId = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($itemId === false, 404);

        $returnTo = route('back-office.pickups.show', $order);
        $redirect = redirect()->to($returnTo, 303);

        try {
            if (! $preview && ! $request->hasValidRelativeSignature()) {
                throw ValidationException::withMessages(['item_cancellation' => 'รอบทวนรายการหมดอายุหรือข้อมูลเปลี่ยน กรุณาทวนใหม่']);
            }

            $rules = [
                'quantity' => ['required', 'integer', 'min:1', 'max:99'],
                'reason' => ['required', Rule::enum(OrderItemCancellationReason::class)],
            ];
            if (! $preview) {
                $rules += [
                    'request_id' => ['required', 'uuid'],
                    'quote_version' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
                    'expected_net' => ['required', 'integer', 'min:0'],
                ];
            }
            $input = Validator::make($preview ? $request->all() : $request->query(), $rules, [
                'quantity.*' => 'เลือกจำนวนที่ตัดออก',
                'reason.*' => 'เลือกเหตุผลที่ปรับรายการ',
            ])->validate();
            $quantity = (int) $input['quantity'];
            $reason = OrderItemCancellationReason::from($input['reason']);

            if ($preview) {
                $review = $cancellations->preview($order->table_session_id, $itemId, $quantity, pickupOrderId: $order->id);
                $confirmationUrl = URL::temporarySignedRoute('back-office.pickups.cancellations.store', now()->addMinutes(10), [
                    'order' => $order->id,
                    'item' => $itemId,
                    'quantity' => $quantity,
                    'reason' => $reason->value,
                    'request_id' => (string) Str::uuid(),
                    'quote_version' => $review['quote']->version(),
                    'expected_net' => $review['adjusted']->netTotalSatang,
                ], absolute: false);

                return view('back-office.payments.cancellation-review', $review + [
                    'pickup' => $order,
                    'quantity' => $quantity,
                    'reason' => $reason,
                    'confirmationUrl' => $confirmationUrl,
                    'returnTo' => $returnTo.'#pickup-item-'.$itemId,
                ]);
            }

            $cancellations->cancel($order->table_session_id, $itemId, $quantity, $reason, $input['request_id'],
                $input['quote_version'], (int) $input['expected_net'], $request->user(), pickupOrderId: $order->id);
        } catch (ValidationException $exception) {
            return $redirect->withErrors(['item_cancellation' => $exception->validator->errors()->first()]);
        }

        return $redirect->with('pickup_notice', 'ปรับรายการและคำนวณยอดใหม่แล้ว');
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
