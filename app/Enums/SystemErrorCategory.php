<?php

namespace App\Enums;

enum SystemErrorCategory: string
{
    case Orders = 'orders';
    case Payments = 'payments';
    case Application = 'application';

    public function label(): string
    {
        return match ($this) {
            self::Orders => 'ระบบสั่งอาหาร',
            self::Payments => 'ระบบชำระเงิน',
            self::Application => 'ระบบทั่วไป',
        };
    }
}
