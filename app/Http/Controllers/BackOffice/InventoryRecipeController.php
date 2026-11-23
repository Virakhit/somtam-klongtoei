<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\InventoryService;
use App\Support\InventoryRecipeInput;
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
        $data = $request->validate(InventoryRecipeInput::rules(), InventoryRecipeInput::messages());
        $lines = InventoryRecipeInput::normalizeLines($data['lines'] ?? []);

        $inventory->saveRecipe($menuItem, $lines, (int) $data['recipe_version'], $request->user());

        return to_route('back-office.inventory.recipes.index')->with('inventory_status', 'บันทึกสูตรของ '.$menuItem->name.' เรียบร้อยแล้ว');
    }
}
