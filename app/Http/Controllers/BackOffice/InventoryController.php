<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\InventoryMovementKind as MovementKind;
use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Services\InventoryService;
use App\Support\InventoryQuantity as Quantity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate(['stock' => ['nullable', Rule::in(['low', 'short'])]])['stock'] ?? null;
        $stock = Ingredient::query();
        $lowStock = (clone $stock)->where('on_hand', '>=', 0)->whereColumn('on_hand', '<=', 'low_stock_at');
        $shortStock = (clone $stock)->where('on_hand', '<', 0);
        $counts = [
            'all' => $stock->count(),
            'low' => $lowStock->count(),
            'short' => $shortStock->count(),
        ];

        $query = match ($filter) {
            'low' => $lowStock,
            'short' => $shortStock,
            default => $stock,
        };
        $ingredients = $query
            ->orderByRaw('CASE WHEN on_hand < 0 THEN 0 WHEN on_hand <= low_stock_at THEN 1 ELSE 2 END')
            ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();

        return view('back-office.inventory.index', compact('filter', 'counts', 'ingredients'));
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'ingredient' => ['nullable', 'integer', 'exists:ingredients,id'],
            'kind' => ['nullable', Rule::enum(MovementKind::class)],
        ]);
        $ingredientId = $filters['ingredient'] ?? null;
        $kind = $filters['kind'] ?? null;
        $ingredients = Ingredient::query()->orderBy('name')->get(['id', 'name']);
        $movements = InventoryMovement::query()
            ->when($ingredientId, fn ($query) => $query->where('ingredient_id', $ingredientId))
            ->when($kind, fn ($query) => $query->where('kind', $kind))
            ->latest('id')->paginate(25)->withQueryString();

        return view('back-office.inventory.history', compact('ingredientId', 'kind', 'ingredients', 'movements'));
    }

    public function create(): View
    {
        return view('back-office.inventory.ingredient-form', ['ingredient' => new Ingredient]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveIngredient($request, new Ingredient);
    }

    public function edit(Ingredient $ingredient): View
    {
        return view('back-office.inventory.ingredient-form', compact('ingredient'));
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        return $this->saveIngredient($request, $ingredient);
    }

    public function stockForm(Ingredient $ingredient, MovementKind $kind): View
    {
        abort_if($kind === MovementKind::Preparation, 404);

        return view('back-office.inventory.stock-form', compact('ingredient', 'kind'));
    }

    public function postStock(Request $request, Ingredient $ingredient, MovementKind $kind, InventoryService $inventory): RedirectResponse
    {
        abort_if($kind === MovementKind::Preparation, 404);

        $receipt = $kind === MovementKind::Receipt;
        $data = $request->validate([
            'quantity' => ['required', Quantity::INPUT_RULE],
            'stock_version' => $receipt ? ['exclude'] : ['required', 'integer', 'min:0'],
            'request_id' => ['required', 'uuid'],
            'reason' => [$receipt ? 'nullable' : 'required', 'string', 'max:240'],
            'reference' => ['nullable', 'string', 'max:120'],
        ], [
            'quantity.required' => 'กรุณาระบุจำนวน',
            'quantity.regex' => 'ระบุจำนวนด้วยตัวเลขไม่เกิน 8 หลัก และทศนิยมไม่เกิน 4 ตำแหน่ง',
            'stock_version.*' => 'กรุณาเปิดฟอร์มใหม่เพื่อดูยอดล่าสุด',
            'request_id.*' => 'กรุณาเปิดฟอร์มใหม่แล้วบันทึกอีกครั้ง',
            'reason.required' => 'กรุณาระบุเหตุผล',
            'reason.max' => 'เหตุผลต้องไม่เกิน 240 ตัวอักษร',
            'reference.max' => 'แหล่งอ้างอิงต้องไม่เกิน 120 ตัวอักษร',
        ]);

        $quantity = Quantity::fromInput((string) $data['quantity']);
        $error = match ($kind) {
            MovementKind::Receipt => $quantity <= 0 ? 'จำนวนรับเข้าต้องมากกว่า 0' : null,
            MovementKind::Count => $quantity < 0 ? 'จำนวนที่นับจริงต้องเป็น 0 ขึ้นไป' : null,
            MovementKind::Adjustment => $quantity === 0 ? 'ระบุจำนวนที่จะเพิ่มหรือลดจากยอดคงเหลือ' : null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['quantity' => $error]);
        }

        $inventory->postManual(
            $ingredient, $kind, $quantity, $receipt ? null : (int) $data['stock_version'],
            Str::lower($data['request_id']), $data['reason'] ?? null, $data['reference'] ?? null, $request->user(),
        );

        return to_route('back-office.inventory.history', ['ingredient' => $ingredient->id])
            ->with('inventory_status', 'บันทึก'.$kind->label().'เรียบร้อยแล้ว');
    }

    private function saveIngredient(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('ingredients')->ignore($ingredient)],
            'base_unit' => $ingredient->exists ? ['prohibited'] : ['required', 'string', 'max:24'],
            'low_stock_at' => ['required', Quantity::INPUT_RULE],
        ], [
            'name.*' => 'ระบุชื่อวัตถุดิบที่ยังไม่ถูกใช้ ความยาวไม่เกิน 120 ตัวอักษร',
            'base_unit.*' => $ingredient->exists ? 'หน่วยฐานเปลี่ยนหลังสร้างวัตถุดิบไม่ได้' : 'ระบุหน่วยฐาน ความยาวไม่เกิน 24 ตัวอักษร',
            'low_stock_at.*' => 'ระบุจุดแจ้งเตือนด้วยตัวเลขไม่เกิน 8 หลัก และทศนิยมไม่เกิน 4 ตำแหน่ง',
        ]);

        $data['low_stock_at'] = Quantity::fromInput((string) $data['low_stock_at']);
        if ($data['low_stock_at'] < 0) {
            throw ValidationException::withMessages(['low_stock_at' => 'จุดแจ้งเตือนต้องเป็น 0 ขึ้นไป']);
        }

        // Treat the unit as immutable even if the request contains an empty field.
        if ($ingredient->exists) {
            unset($data['base_unit']);
        }

        try {
            $ingredient->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'มีวัตถุดิบชื่อนี้แล้ว']);
        }

        return to_route('back-office.inventory.index')->with('inventory_status', 'บันทึกวัตถุดิบเรียบร้อยแล้ว');
    }
}
