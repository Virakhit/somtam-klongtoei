<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMenuItemRequest;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\InventoryService;
use App\Support\InventoryRecipeInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MenuItemController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $ingredients = $this->recipeIngredients();
        $items = MenuItem::query()->with('options')
            ->when($ingredients !== null, fn ($query) => $query->with('inventoryRecipe'))
            ->orderBy('name')->orderBy('id');

        match ($status) {
            'available' => $items->available(),
            'unavailable' => $items->where('is_available', false),
            'archived' => $items->onlyTrashed(),
            default => null,
        };

        $editMenuItem = null;
        $editId = filter_var($request->old('_menu_edit'), FILTER_VALIDATE_INT);
        if ($request->session()->has('errors') && $editId) {
            $item = MenuItem::query()->with('options')->find($editId);
            if ($item && $request->user()->can('update', $item)) {
                $editMenuItem = $item->load('inventoryRecipe');
            }
        }

        return view('back-office.menu.index', [
            'items' => $items->paginate(20)->withQueryString(),
            'status' => $status,
            'editMenuItem' => $editMenuItem,
            'ingredients' => $ingredients,
        ]);
    }

    public function create(): View
    {
        return view('back-office.menu.form', [
            'menuItem' => new MenuItem,
            'ingredients' => $this->recipeIngredients(),
        ]);
    }

    public function store(SaveMenuItemRequest $request): RedirectResponse
    {
        $this->saveItem($request);

        return to_route('back-office.menu.index')->with('menu_status', 'เพิ่มเมนูแล้ว');
    }

    public function edit(Request $request, MenuItem $menuItem): View
    {
        $menuItem->load('options', 'inventoryRecipe');
        $ingredients = $this->recipeIngredients();

        if ($request->boolean('modal')) {
            return view('back-office.menu.edit-dialog-content', [
                'menuItem' => $menuItem,
                'ingredients' => $ingredients,
                'restoreInput' => false,
            ]);
        }

        return view('back-office.menu.form', compact('menuItem', 'ingredients'));
    }

    public function update(SaveMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $this->saveItem($request, $menuItem);

        $redirect = $request->input('_menu_edit') === (string) $menuItem->getKey()
            ? back(fallback: route('back-office.menu.index'))
            : to_route('back-office.menu.index');

        return $redirect->with('menu_status', 'บันทึกเมนูแล้ว');
    }

    public function availability(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $data = $request->validate(['is_available' => ['required', 'boolean']], [
            'is_available.required' => 'กรุณาระบุสถานะการขาย',
            'is_available.boolean' => 'สถานะการขายไม่ถูกต้อง',
        ]);

        DB::transaction(function () use ($menuItem, $data) {
            $item = $this->lockItem($menuItem);
            $item->update($data);
        }, 3);

        return back()->with('menu_status', $data['is_available'] ? 'เปิดขายเมนูแล้ว' : 'ปิดขายเมนูแล้ว');
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        DB::transaction(function () use ($menuItem) {
            $item = $this->lockItem($menuItem);
            $item->update(['is_available' => false]);
            $item->delete();
        }, 3);

        return to_route('back-office.menu.index', ['status' => 'archived'])->with('menu_status', 'เก็บเมนูแล้ว');
    }

    private function saveItem(SaveMenuItemRequest $request, ?MenuItem $menuItem = null): void
    {
        $imagePath = $request->file('image')?->store('menu-images', 'local');
        if ($imagePath === false) {
            throw ValidationException::withMessages(['image' => 'บันทึกรูปเมนูไม่สำเร็จ กรุณาลองอีกครั้ง']);
        }

        try {
            $previousImagePath = DB::transaction(function () use ($request, $menuItem, $imagePath) {
                $item = $menuItem === null ? new MenuItem : $this->lockItem($menuItem);
                $previousImagePath = $item->image_path;
                $item->fill($request->itemAttributes());
                if ($imagePath !== null) {
                    $item->image_path = $imagePath;
                }
                $item->save();
                $this->saveOptions($item, $request->optionAttributes());

                $recipeVersion = $request->validated('recipe_version');
                if ($recipeVersion !== null) {
                    $lines = InventoryRecipeInput::normalizeLines($request->validated('lines', []));
                    $this->inventory->saveRecipe($item, $lines, (int) $recipeVersion, $request->user());
                }

                return $previousImagePath;
            }, 3);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('local')->delete($imagePath);
            }

            throw $exception;
        }

        if ($imagePath !== null && $previousImagePath !== null) {
            Storage::disk('local')->delete($previousImagePath);
        }
    }

    private function recipeIngredients(): ?Collection
    {
        return Gate::allows('manage', Ingredient::class)
            ? Ingredient::query()->orderBy('name')->get(['id', 'name', 'base_unit'])
            : null;
    }

    private function lockItem(MenuItem $menuItem): MenuItem
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite serializes writers and ignores SELECT FOR UPDATE.
            DB::table('menu_items')->where('id', $menuItem->id)->update(['id' => DB::raw('id')]);
        }

        return MenuItem::query()->lockForUpdate()->findOrFail($menuItem->id);
    }

    private function saveOptions(MenuItem $item, array $options): void
    {
        $remaining = $item->options()->lockForUpdate()->get()->keyBy('id');

        foreach ($options as $field => $attributes) {
            $id = $attributes['id'];
            unset($attributes['id']);
            if ($id === null) {
                $item->options()->create($attributes);

                continue;
            }

            $option = $remaining->pull($id);
            if ($option === null || $option->type !== $attributes['type']) {
                throw ValidationException::withMessages([$field => 'ตัวเลือกนี้เปลี่ยนแปลงแล้ว กรุณาเปิดหน้าแก้ไขใหม่']);
            }

            $option->update($attributes);
        }

        if ($remaining->isNotEmpty()) {
            $item->options()->whereKey($remaining->modelKeys())->delete();
        }
    }
}
