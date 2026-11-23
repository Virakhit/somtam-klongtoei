<?php

namespace App\Models;

use App\Enums\PromotionDiscountType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'starts_at', 'ends_at', 'minimum_subtotal_satang', 'discount_type', 'discount_value'])]
class Promotion extends Model
{
    public const TIMEZONE = 'Asia/Bangkok';

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'minimum_subtotal_satang' => 'integer',
            'discount_type' => PromotionDiscountType::class,
            'discount_value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @param Builder<Promotion> $query */
    #[Scope]
    protected function activeAt(Builder $query, CarbonImmutable $at): void
    {
        $query->where('is_active', true)
            ->where('starts_at', '<=', $at->utc())
            ->where('ends_at', '>', $at->utc());
    }

    /** @param Builder<Promotion> $query */
    #[Scope]
    protected function eligibleFor(Builder $query, int $subtotalSatang, CarbonImmutable $at): void
    {
        $query->activeAt($at)->where('minimum_subtotal_satang', '<=', $subtotalSatang);
    }
}
