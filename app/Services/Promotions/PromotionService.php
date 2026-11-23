<?php

namespace App\Services\Promotions;

use App\Enums\PromotionDiscountType;
use App\Models\Promotion;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;

class PromotionService
{
    private const BASIS_POINTS_PER_WHOLE = 10_000;

    /** @return Collection<int, Promotion> */
    public function available(int $subtotalSatang, ?DateTimeInterface $at = null): Collection
    {
        $this->ensureValidSubtotal($subtotalSatang);

        return Promotion::query()
            ->eligibleFor($subtotalSatang, $this->instant($at))
            ->orderBy('id')
            ->get();
    }

    /**
     * Pass a subtotal calculated from the order snapshots on the server.
     * At confirmation, lock the table session before quoting inside that transaction.
     */
    public function quote(
        ?int $promotionId,
        int $subtotalSatang,
        ?DateTimeInterface $at = null,
        bool $lockForUpdate = false,
    ): PromotionQuote {
        $this->ensureValidSubtotal($subtotalSatang);

        if ($promotionId === null) {
            return new PromotionQuote(null, null, $subtotalSatang, 0);
        }

        $query = Promotion::query()->eligibleFor($subtotalSatang, $this->instant($at));

        if ($lockForUpdate) {
            if ($query->getConnection()->transactionLevel() === 0) {
                throw new LogicException('Quoting with a promotion lock requires a transaction.');
            }

            $query->lockForUpdate();
        }

        $promotion = $query->find($promotionId);
        if ($promotion === null) {
            throw ValidationException::withMessages([
                'promotion_id' => 'โปรโมชันนี้ใช้กับยอดปัจจุบันไม่ได้ กรุณาเลือกอีกครั้ง',
            ]);
        }

        $discount = match ($promotion->discount_type) {
            PromotionDiscountType::Fixed => $promotion->discount_value,
            PromotionDiscountType::Percent => $this->percentageDiscount($subtotalSatang, $promotion->discount_value),
        };

        return new PromotionQuote(
            $promotion->getKey(),
            $promotion->name,
            $subtotalSatang,
            min($discount, $subtotalSatang),
        );
    }

    private function percentageDiscount(int $subtotalSatang, int $basisPoints): int
    {
        $divisor = self::BASIS_POINTS_PER_WHOLE;

        // Divide first to avoid overflow and round fractional satang down.
        return intdiv($subtotalSatang, $divisor) * $basisPoints
            + intdiv(($subtotalSatang % $divisor) * $basisPoints, $divisor);
    }

    private function instant(?DateTimeInterface $at): CarbonImmutable
    {
        return $at === null ? CarbonImmutable::now('UTC') : CarbonImmutable::instance($at);
    }

    private function ensureValidSubtotal(int $subtotalSatang): void
    {
        if ($subtotalSatang < 0) {
            throw new InvalidArgumentException('Subtotal must be non-negative.');
        }
    }
}
