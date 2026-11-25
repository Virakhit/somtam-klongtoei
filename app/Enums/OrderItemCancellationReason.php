<?php

namespace App\Enums;

enum OrderItemCancellationReason: string
{
    case Missing = 'missing';
    case Incomplete = 'incomplete';

    public function label(): string
    {
        return match ($this) {
            self::Missing => 'ไม่ได้รับ',
            self::Incomplete => 'ได้ไม่ครบ',
        };
    }
}
