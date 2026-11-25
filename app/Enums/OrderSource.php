<?php

namespace App\Enums;

enum OrderSource: string
{
    case Qr = 'qr';
    case MobilePos = 'mobile_pos';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR',
            self::MobilePos => 'Mobile POS',
            self::Pickup => 'กลับบ้าน',
        };
    }
}
