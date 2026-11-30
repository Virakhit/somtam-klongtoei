<?php

namespace App\Services\Ordering;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class OrderPricesChanged extends RuntimeException implements ShouldntReport
{
    /** @param list<int> $unitPrices Prices in submitted line order, including selected options. */
    public function __construct(private readonly array $unitPrices)
    {
        parent::__construct('ราคาอาหารเปลี่ยนแล้ว กรุณาตรวจยอดใหม่ในตะกร้าแล้วกดยืนยันอีกครั้ง');
    }

    public function render(Request $request): Response
    {
        $errors = ['prices' => [$this->getMessage()]];

        return $request->expectsJson()
            ? response()->json(['errors' => $errors, 'unit_prices_satang' => $this->unitPrices], 422)
            : back()->withErrors($errors);
    }
}
