<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;

final readonly class CheckoutQuote
{
    /** @param Collection<int, Order>|null $orders */
    public function __construct(
        public int $tableSessionId,
        public int $orderCount,
        public int $subtotalSatang,
        public int $discountSatang,
        public ?int $promotionId,
        public ?string $promotionName,
        public ?Collection $orders = null,
    ) {}

    public function netSatang(): int
    {
        return $this->subtotalSatang - $this->discountSatang;
    }

    public function version(): string
    {
        return hash('sha256', implode('|', [
            $this->tableSessionId,
            $this->orderCount,
            $this->subtotalSatang,
            $this->discountSatang,
            $this->promotionId,
        ]));
    }

    public static function baht(int $satang): string
    {
        return number_format(intdiv($satang, 100)).'.'.str_pad((string) ($satang % 100), 2, '0', STR_PAD_LEFT);
    }
}
