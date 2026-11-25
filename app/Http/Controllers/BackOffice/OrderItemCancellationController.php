<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\OrderItemCancellationReason;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Services\Payments\OrderItemCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderItemCancellationController extends Controller
{
    public function __construct(private readonly OrderItemCancellationService $cancellations) {}

    public function preview(Request $request, string $tableSession, string $item): RedirectResponse|View
    {
        return $this->handle($request, $tableSession, $item, preview: true);
    }

    public function store(Request $request, string $tableSession, string $item): RedirectResponse
    {
        return $this->handle($request, $tableSession, $item, preview: false);
    }

    private function handle(Request $request, string $tableSession, string $item, bool $preview): RedirectResponse|View
    {
        abort_unless($request->user()->canAny(['access-shop', 'access-admin', 'access-employee']), 403);
        $roundId = filter_var($tableSession, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $itemId = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($roundId === false || $itemId === false, 404);

        $data = $preview ? $request->all() : $request->query();
        $method = ($data['method'] ?? null) === PaymentMethod::Cash->value ? PaymentMethod::Cash : PaymentMethod::Qr;
        $returnTo = route('back-office.payments.index', ['session' => $roundId, 'method' => $method->value]);
        $redirect = redirect()->to($returnTo, 303);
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

        try {
            if (! $preview && ! $request->hasValidRelativeSignature()) {
                throw ValidationException::withMessages(['item_cancellation' => 'รอบทวนรายการหมดอายุหรือข้อมูลเปลี่ยน กรุณาทวนใหม่']);
            }

            $input = Validator::make($data, $rules, [
                'quantity.*' => 'เลือกจำนวนที่ไม่ได้รับ',
                'reason.*' => 'เลือกเหตุผลที่ปรับรายการ',
                'request_id.*' => 'กรุณาทวนการปรับรายการอีกครั้ง',
                'quote_version.*' => 'กรุณาทวนการปรับรายการอีกครั้ง',
                'expected_net.*' => 'กรุณาทวนการปรับรายการอีกครั้ง',
            ])->validate();
            $quantity = (int) $input['quantity'];
            $reason = OrderItemCancellationReason::from($input['reason']);

            if ($preview) {
                $review = $this->cancellations->preview($roundId, $itemId, $quantity);
                $confirmationUrl = URL::temporarySignedRoute('back-office.payments.cancellations.store', now()->addMinutes(10), [
                    'tableSession' => $roundId,
                    'item' => $itemId,
                    'method' => $method->value,
                    'quantity' => $quantity,
                    'reason' => $reason->value,
                    'request_id' => (string) Str::uuid(),
                    'quote_version' => $review['quote']->version(),
                    'expected_net' => $review['adjusted']->netTotalSatang,
                ], absolute: false);

                return view('back-office.payments.cancellation-review', $review + [
                    'quantity' => $quantity,
                    'reason' => $reason,
                    'confirmationUrl' => $confirmationUrl,
                    'returnTo' => $returnTo.'&adjust='.$itemId.'#payment-item-'.$itemId,
                ]);
            }

            $this->cancellations->cancel($roundId, $itemId, $quantity, $reason, strtolower($input['request_id']),
                $input['quote_version'], (int) $input['expected_net'], $request->user());
        } catch (ValidationException $exception) {
            return $redirect->withErrors(['item_cancellation' => $exception->validator->errors()->first()])
                ->with('cancellation_item', $itemId)
                ->withInput(array_intersect_key($data, array_flip(['quantity', 'reason'])));
        }

        return $redirect->with('payment_status', 'ปรับรายการและคำนวณยอดใหม่แล้ว');
    }
}
