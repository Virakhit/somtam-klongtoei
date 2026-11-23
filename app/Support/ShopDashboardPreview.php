<?php

namespace App\Support;

class ShopDashboardPreview
{
    public static function snapshot(string $period): array
    {
        $today = $period === 'today';
        $statuses = [
            'available' => ['label' => 'ว่าง', 'icon' => 'table'],
            'occupied' => ['label' => 'ใช้งาน', 'icon' => 'cutlery'],
            'checkout' => ['label' => 'รอชำระ', 'icon' => 'wallet'],
        ];

        $tables = [];
        $firstRow = [0, 420, 780, 1250, 560, 0, 340, 920, 0, 660];
        $remaining = [620, 0, 480, 720, 0, 260, 530, 0, 840, 410];

        foreach (array_merge($firstRow, $remaining) as $index => $amount) {
            $status = $amount === 0 ? 'available' : 'occupied';
            if (in_array($index, [3, 9], true)) {
                $status = 'checkout';
            }
            $tables[] = [
                'number' => chr(65 + intdiv($index, 5)).sprintf('%02d', $index % 5 + 1),
                'status' => $status,
                'amount' => $amount,
            ];
        }

        $orders = [
            ['A04', 'QR-0178', 'ตำไทย, ไก่ทอด, ข้าวเหนียว', 1250, 'checkout'],
            ['A03', 'QR-0177', 'ตำปูปลาร้า, คอหมูย่าง', 780, 'preparing'],
            ['B05', 'QR-0176', 'ตำข้าวโพด, ไส้กรอกอีสาน', 660, 'checkout'],
            ['A02', 'QR-0175', 'ตำไทย, หมูทอด, น้ำตกคอหมู', 420, 'served'],
            ['B03', 'QR-0174', 'ตำแตง, ลาบหมู', 920, 'preparing'],
        ];

        if (! $today) {
            $orders = [
                ['B02', 'QR-0092', 'คอหมูย่าง, ลาบหมู', 640, 'paid'],
                ['A05', 'QR-0091', 'ตำไทย, ข้าวเหนียว', 390, 'paid'],
                ['A01', 'QR-0090', 'ตำปูปลาร้า, ไก่ทอด', 710, 'paid'],
                ['B04', 'QR-0089', 'ตำข้าวโพด, ไส้กรอกอีสาน', 520, 'paid'],
                ['C03', 'QR-0088', 'ตำแตง, หมูทอด', 460, 'paid'],
            ];
        }

        $todaySales = [280, 420, 720, 970, 980, 650, 960, 1210, 1690, 2180, 1390, 1000];
        $yesterdaySales = [200, 350, 620, 780, 810, 560, 850, 1090, 1370, 1940, 1190, 840];
        $hourly = $today ? $todaySales : $yesterdaySales;

        return [
            'tables' => $tables,
            'statuses' => $statuses,
            'orders' => $orders,
            'orderCount' => $today ? 86 : 77,
            'orderChange' => $today ? (int) round((86 / 77 - 1) * 100) : null,
            'sales' => array_sum($hourly),
            'salesChange' => $today ? (int) round((array_sum($todaySales) / array_sum($yesterdaySales) - 1) * 100) : null,
            'hourly' => array_map(fn ($index, $value) => ['label' => (10 + $index).':00', 'value' => $value], array_keys($hourly), $hourly),
            'popular' => $today
                ? [['ส้มตำไทย', 28, 1960], ['คอหมูย่าง', 24, 2160], ['ตำปูปลาร้า', 20, 1800]]
                : [['ส้มตำไทย', 24, 1680], ['ตำปูปลาร้า', 20, 1800], ['คอหมูย่าง', 18, 1620]],
        ];
    }
}
