<?php

namespace App\Enums;

enum OrderSource: string
{
    case Qr = 'qr';
    case MobilePos = 'mobile_pos';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR',
            self::MobilePos => 'Mobile POS',
        };
    }
}
