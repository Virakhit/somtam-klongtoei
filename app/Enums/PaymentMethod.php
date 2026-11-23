<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Qr = 'qr';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR',
            self::Cash => 'เงินสด',
        };
    }
}
