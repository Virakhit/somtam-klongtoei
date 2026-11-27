<?php

namespace App\Enums;

enum StockShortageMode: string
{
    case CheckManually = 'check_manually';
    case PauseSales = 'pause_sales';

    public function label(): string
    {
        return match ($this) {
            self::CheckManually => 'ให้พนักงานตรวจของจริง',
            self::PauseSales => 'พักขายอัตโนมัติเมื่อวัตถุดิบไม่พอ',
        };
    }
}
