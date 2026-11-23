<?php

namespace App\Support;

final class InventoryRecipeInput
{
    public const MAX_LINES = 50;

    public static function rules(): array
    {
        return [
            'recipe_version' => ['required', 'integer', 'min:0'],
            'lines' => ['sometimes', 'array', 'max:'.self::MAX_LINES],
            'lines.*' => ['required', 'array'],
            'lines.*.ingredient_id' => ['bail', 'required_with:lines.*.quantity', 'nullable', 'integer', 'distinct', 'exists:ingredients,id'],
            'lines.*.quantity' => ['bail', 'required_with:lines.*.ingredient_id', 'nullable', InventoryQuantity::INPUT_RULE, 'numeric', 'gt:0'],
        ];
    }

    public static function messages(): array
    {
        return [
            'recipe_version.*' => 'กรุณาเปิดสูตรล่าสุดแล้วบันทึกอีกครั้ง',
            'lines.max' => 'หนึ่งสูตรใช้วัตถุดิบได้สูงสุด :max รายการ',
            'lines.*.ingredient_id.distinct' => 'เลือกวัตถุดิบแต่ละชนิดเพียงครั้งเดียวต่อสูตร',
            'lines.*.ingredient_id.*' => 'กรุณาเลือกวัตถุดิบจากรายการ',
            'lines.*.quantity.*' => 'ระบุปริมาณต่อหนึ่งหน่วยขายมากกว่า 0 ไม่เกิน 8 หลัก และทศนิยมไม่เกิน 4 ตำแหน่ง',
        ];
    }

    /** @return list<array{ingredient_id: int, quantity: int}> */
    public static function normalizeLines(array $lines): array
    {
        return collect($lines)
            ->filter(fn (array $line) => isset($line['ingredient_id']))
            ->map(fn (array $line) => [
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity' => InventoryQuantity::fromInput((string) $line['quantity']),
            ])->sortBy('ingredient_id')->values()->all();
    }
}
