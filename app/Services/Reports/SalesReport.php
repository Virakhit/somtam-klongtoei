<?php

namespace App\Services\Reports;

final readonly class SalesReport
{
    public const RANKING_DESCRIPTION = 'รวมจำนวนตามชื่อเมนูที่บันทึกตอนสั่งในรอบที่ยืนยันชำระแล้ว โดยตัดออเดอร์ยกเลิกออก เรียงจากจำนวนมากไปน้อย หากเท่ากันให้เรียงตามชื่อเมนู';

    /**
     * @param  list<array{name: string, quantity: int}>  $menuItems
     * @param  array<int, int>  $hourlyNetSatang
     */
    public function __construct(
        public int $netSatang,
        public int $confirmedSessions,
        public array $menuItems,
        public array $hourlyNetSatang = [],
    ) {}

    public function netBaht(bool $groupThousands = false): string
    {
        $baht = (string) intdiv($this->netSatang, 100);

        if ($groupThousands) {
            $baht = preg_replace('/\B(?=(?:[0-9]{3})+$)/', ',', $baht);
        }

        return $baht.sprintf('.%02d', $this->netSatang % 100);
    }
}
