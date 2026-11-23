<?php

namespace App\Enums;

enum PromotionDiscountType: string
{
    case Fixed = 'fixed';
    case Percent = 'percent';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'จำนวนเงิน',
            self::Percent => 'เปอร์เซ็นต์',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::Fixed => 'บาท',
            self::Percent => '%',
        };
    }
}
