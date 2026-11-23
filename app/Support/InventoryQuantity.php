<?php

namespace App\Support;

final class InventoryQuantity
{
    private const SCALE = 10000;

    public const INPUT_RULE = 'regex:/^-?[0-9]{1,8}(?:\.[0-9]{1,4})?$/D';

    /** Convert a validated decimal to exact ten-thousandths of the base unit. */
    public static function fromInput(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-'), 2), 2, '');
        $units = (int) $whole * self::SCALE + (int) str_pad($fraction, 4, '0');

        return str_starts_with($value, '-') ? -$units : $units;
    }

    public static function display(int $units): string
    {
        $whole = abs(intdiv($units, self::SCALE));
        $fraction = abs($units % self::SCALE);
        $suffix = $fraction === 0 ? '' : '.'.rtrim(str_pad((string) $fraction, 4, '0', STR_PAD_LEFT), '0');

        return ($units < 0 ? '-' : '').$whole.$suffix;
    }
}
