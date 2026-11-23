<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Services\Promotions\PromotionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PromotionServiceTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('eligibilityCases')]
    public function test_listing_and_quoting_enforce_the_same_eligibility(
        string $time,
        int $subtotal,
        bool $enabled,
        bool $eligible,
    ): void {
        $promotion = $this->promotion([], $enabled);
        $service = app(PromotionService::class);
        $at = CarbonImmutable::parse($time, Promotion::TIMEZONE);

        $this->assertSame($eligible ? [$promotion->id] : [], $service->available($subtotal, $at)->modelKeys());

        if ($eligible) {
            $quote = $service->quote($promotion->id, $subtotal, $at);
            $this->assertSame(1000, $quote->discountSatang);
            $this->assertSame($subtotal - 1000, $quote->netTotalSatang);

            return;
        }

        $this->expectException(ValidationException::class);
        $service->quote($promotion->id, $subtotal, $at);
    }

    public static function eligibilityCases(): array
    {
        return [
            'one second before start' => ['2026-11-23 10:29:59', 5000, true, false],
            'exact start and exact minimum' => ['2026-11-23 10:30:00', 5000, true, true],
            'last second before end' => ['2026-11-23 17:44:59', 5000, true, true],
            'exact end' => ['2026-11-23 17:45:00', 5000, true, false],
            'after end' => ['2026-11-23 17:45:01', 5000, true, false],
            'disabled' => ['2026-11-23 10:30:00', 5000, false, false],
            'one satang below minimum' => ['2026-11-23 10:30:00', 4999, true, false],
        ];
    }

    public function test_quotes_round_percentages_down_and_cap_fixed_discounts(): void
    {
        $fixed = $this->promotion(['discount_value' => 99999]);
        $percent = $this->promotion(['discount_type' => 'percent', 'discount_value' => 1257]);
        $full = $this->promotion(['discount_type' => 'percent', 'discount_value' => 10000]);
        $service = app(PromotionService::class);
        $at = CarbonImmutable::parse('2026-11-23 08:00:00', 'UTC');

        $fixedQuote = $service->quote($fixed->id, 5001, $at);
        $this->assertSame(5001, $fixedQuote->discountSatang);
        $this->assertSame(0, $fixedQuote->netTotalSatang);

        $percentQuote = $service->quote($percent->id, 5001, $at);
        $this->assertSame(628, $percentQuote->discountSatang);
        $this->assertSame(4373, $percentQuote->netTotalSatang);
        $this->assertSame(PHP_INT_MAX, $service->quote($full->id, PHP_INT_MAX, $at)->discountSatang);

        $noPromotion = $service->quote(null, 5001, $at);
        $this->assertNull($noPromotion->promotionId);
        $this->assertNull($noPromotion->promotionName);
        $this->assertSame(0, $noPromotion->discountSatang);
        $this->assertSame(5001, $noPromotion->netTotalSatang);
    }

    public function test_confirmation_can_take_a_snapshot_and_subsequent_quotes_recheck_availability(): void
    {
        $promotion = $this->promotion();
        $service = app(PromotionService::class);
        $at = CarbonImmutable::parse('2026-11-23 08:00:00', 'UTC');

        $quote = DB::transaction(fn () => $service->quote($promotion->id, 6000, $at, lockForUpdate: true));

        $promotion->name = 'ชื่อใหม่';
        $promotion->discount_value = 1;
        $promotion->is_active = false;
        $promotion->save();

        $this->assertSame($promotion->id, $quote->promotionId);
        $this->assertSame('โปรมื้อกลางวัน', $quote->promotionName);
        $this->assertSame(6000, $quote->subtotalSatang);
        $this->assertSame(1000, $quote->discountSatang);
        $this->assertSame(5000, $quote->netTotalSatang);

        $this->expectException(ValidationException::class);
        $service->quote($promotion->id, 6000, $at);
    }

    private function promotion(array $attributes = [], bool $enabled = true): Promotion
    {
        $promotion = new Promotion(array_replace([
            'name' => 'โปรมื้อกลางวัน',
            'starts_at' => '2026-11-23 03:30:00',
            'ends_at' => '2026-11-23 10:45:00',
            'minimum_subtotal_satang' => 5000,
            'discount_type' => 'fixed',
            'discount_value' => 1000,
        ], $attributes));
        $promotion->is_active = $enabled;
        $promotion->save();

        return $promotion;
    }
}
