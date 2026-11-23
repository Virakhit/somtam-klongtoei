<?php

namespace App\Services\Promotions;

final readonly class PromotionQuote
{
    public int $netTotalSatang;

    public function __construct(
        public ?int $promotionId,
        public ?string $promotionName,
        public int $subtotalSatang,
        public int $discountSatang,
    ) {
        $this->netTotalSatang = $subtotalSatang - $discountSatang;
    }
}
