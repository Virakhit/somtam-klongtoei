<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ShopSetting;
use App\Models\TableSession;

class ClosedRoundReceipt
{
    private const MAX_EXPORT_ITEMS = 800;

    public function confirmedPayment(TableSession $round): ?Payment
    {
        return Payment::query()->whereBelongsTo($round)->whereNotNull('confirmed_at')
            ->first(['id', 'net_satang', 'discount_satang', 'payment_method', 'cash_received_satang', 'confirmed_at']);
    }

    public function document(TableSession $round, Payment $payment, bool $export): ?array
    {
        $items = OrderItem::query()->whereIn('order_id', Order::query()->billable()->whereBelongsTo($round)->select('id'))
            ->orderBy('order_id')->orderBy('id')
            ->when($export, fn ($query) => $query->limit(self::MAX_EXPORT_ITEMS + 1))
            ->get(['menu_item_name', 'quantity', 'cancelled_quantity', 'unit_price_satang', 'line_total_satang', 'options_snapshot']);

        if ($export && $items->count() > self::MAX_EXPORT_ITEMS) {
            return null;
        }

        $shop = ShopSetting::query()->find(ShopSetting::PROFILE_ID, ['name']) ?? new ShopSetting;
        $cash = $payment->payment_method === PaymentMethod::Cash ? $payment->cash_received_satang : null;

        return [
            'shop' => $shop->displayName(),
            'reference' => $payment->id,
            'table' => $round->table->name,
            'confirmedAt' => $payment->confirmed_at->setTimezone('Asia/Bangkok')->locale('th')->isoFormat('D MMM YYYY [เวลา] HH:mm').' น.',
            'method' => $payment->payment_method->label(),
            'items' => $items->map(fn (OrderItem $item) => [
                'name' => $item->menu_item_name,
                'quantity' => $item->chargedQuantity(),
                'amount' => $this->baht($item->chargedTotalSatang()),
                'options' => array_column($item->options_snapshot ?? [], 'name'),
                ...($item->cancelled_quantity > 0 ? ['cancelledQuantity' => $item->cancelled_quantity] : []),
            ])->all(),
            'totals' => [
                ['label' => 'ยอดก่อนส่วนลด', 'amount' => $this->baht($payment->net_satang + $payment->discount_satang)],
                ['label' => 'ส่วนลด', 'amount' => ($payment->discount_satang > 0 ? '−' : '').$this->baht($payment->discount_satang)],
            ],
            'paid' => $this->baht($payment->net_satang),
            'cash' => $cash === null ? [] : [
                ['label' => 'เงินสดที่รับ', 'amount' => $this->baht($cash)],
                ['label' => 'เงินทอน', 'amount' => $this->baht($cash - $payment->net_satang)],
            ],
        ];
    }

    private function baht(int $satang): string
    {
        return '฿'.number_format($satang / 100, 2);
    }
}
