<?php

namespace App\Enums;

enum InventoryMovementKind: string
{
    case Receipt = 'receipt';
    case Count = 'count';
    case Adjustment = 'adjustment';
    case Preparation = 'preparation';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'รับเข้า',
            self::Count => 'นับจริง',
            self::Adjustment => 'ปรับยอด',
            self::Preparation => 'ตัดตามสูตร',
        };
    }
}
