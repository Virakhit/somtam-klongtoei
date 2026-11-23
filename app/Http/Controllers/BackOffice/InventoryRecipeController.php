<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\InventoryService;
use App\Support\InventoryQuantity as Quantity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryRecipeController extends Controller
{
    public function index(): View
    {
        $menuItems = MenuItem::query()->with('inventoryRecipe')->orderBy('name')->orderBy('id')->paginate(25);

        return view('back-office.inventory.recipes', compact('menuItems'));
    }

    public function edit(MenuItem $menuItem): View
    {
        $recipe = $menuItem->inventoryRecipe;
        $ingredients = Ingredient::query()->orderBy('name')->get();

        return view('back-office.inventory.recipe-form', compact('menuItem', 'recipe', 'ingredients'));
    }

    public function update(Request $request, MenuItem $menuItem, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'recipe_version' => ['required', 'integer', 'min:0'],
            'lines' => ['sometimes', 'array', 'max:50'],
            'lines.*' => ['required', 'array'],
            'lines.*.ingredient_id' => ['bail', 'required_with:lines.*.quantity', 'nullable', 'integer', 'distinct', 'exists:ingredients,id'],
            'lines.*.quantity' => ['bail', 'required_with:lines.*.ingredient_id', 'nullable', Quantity::INPUT_RULE, 'numeric', 'gt:0'],
        ], [
            'recipe_version.*' => 'กรุณาเปิดสูตรล่าสุดแล้วบันทึกอีกครั้ง',
            'lines.max' => 'หนึ่งสูตรใช้วัตถุดิบได้สูงสุด 50 รายการ',
            'lines.*.ingredient_id.distinct' => 'เลือกวัตถุดิบแต่ละชนิดเพียงครั้งเดียวต่อสูตร',
            'lines.*.ingredient_id.*' => 'กรุณาเลือกวัตถุดิบจากรายการ',
            'lines.*.quantity.*' => 'ระบุปริมาณต่อหนึ่งหน่วยขายมากกว่า 0 ไม่เกิน 8 หลัก และทศนิยมไม่เกิน 4 ตำแหน่ง',
        ]);

        $lines = collect($data['lines'] ?? [])
            ->filter(fn (array $line) => isset($line['ingredient_id']))
            ->map(fn (array $line) => [
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity' => Quantity::fromInput((string) $line['quantity']),
            ])->sortBy('ingredient_id')->values()->all();

        $inventory->saveRecipe($menuItem, $lines, (int) $data['recipe_version'], $request->user());

        return to_route('back-office.inventory.recipes.index')->with('inventory_status', 'บันทึกสูตรของ '.$menuItem->name.' เรียบร้อยแล้ว');
    }
}
