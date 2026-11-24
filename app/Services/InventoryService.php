<?php

namespace App\Services;

use App\Enums\InventoryMovementKind as MovementKind;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\InventoryRecipe;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function postManual(
        Ingredient $ingredient,
        MovementKind $kind,
        int $quantity,
        ?int $expectedVersion,
        string $requestId,
        ?string $reason,
        ?string $reference,
        ?User $actor,
    ): void {
        $requestHash = hash('sha256', json_encode([
            $kind->value, $quantity, $expectedVersion, $reason, $reference, $actor?->id,
        ], JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($ingredient, $kind, $quantity, $expectedVersion, $requestId, $reason, $reference, $actor, $requestHash): void {
            $this->lockSqliteWriter('ingredients', $ingredient->id);
            $current = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
            $existing = InventoryMovement::query()->where('ingredient_id', $current->id)
                ->where('request_id', $requestId)->first();

            if ($existing !== null) {
                abort_unless(hash_equals($existing->request_hash, $requestHash), 409, 'รหัสบันทึกนี้ถูกใช้แล้ว กรุณาเปิดฟอร์มใหม่');

                return;
            }

            if ($kind !== MovementKind::Receipt && $current->stock_version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'stock_version' => 'ยอดคงเหลือเปลี่ยนระหว่างบันทึก กรุณาตรวจยอดล่าสุดและกรอกจำนวนใหม่',
                ]);
            }

            $delta = $kind === MovementKind::Count ? $quantity - $current->on_hand : $quantity;
            $this->recordMovement($current, $kind, $delta, $actor, [
                'reason' => $reason,
                'reference' => $reference,
                'request_id' => $requestId,
                'request_hash' => $requestHash,
            ]);
        }, 5);
    }

    /** @param list<array{ingredient_id: int, quantity: int}> $lines */
    public function saveRecipe(MenuItem $menuItem, array $lines, int $expectedVersion, ?User $actor): void
    {
        DB::transaction(function () use ($menuItem, $lines, $expectedVersion, $actor): void {
            $this->lockSqliteWriter('menu_items', $menuItem->id);
            MenuItem::query()->lockForUpdate()->findOrFail($menuItem->id);
            $current = $this->currentRecipe($menuItem->id);

            if (($current?->lines ?? []) === $lines) {
                return;
            }

            if (($current?->id ?? 0) !== $expectedVersion) {
                throw ValidationException::withMessages(['recipe_version' => 'สูตรเปลี่ยนระหว่างบันทึก กรุณาตรวจสูตรล่าสุดแล้วแก้ไขใหม่']);
            }

            InventoryRecipe::query()->create([
                'menu_item_id' => $menuItem->id,
                'lines' => $lines,
                'user_id' => $actor?->id,
            ]);
        }, 5);
    }

    /** Called within the order transition transaction, with the order already locked. */
    public function deductForPreparation(Order $order, ?User $actor): void
    {
        $items = $order->items()->whereNotNull('menu_item_id')->orderBy('id')->get();
        $menuIds = $items->pluck('menu_item_id')->unique()->all();
        $menus = MenuItem::withTrashed()->whereKey($menuIds)->orderBy('id')->lockForUpdate()->pluck('id');
        $recipes = $menus->mapWithKeys(fn (int $id) => [$id => $this->currentRecipe($id)]);
        $usage = [];

        foreach ($items as $item) {
            $recipe = $recipes->get($item->menu_item_id);

            foreach ($recipe?->lines ?? [] as $line) {
                $usage[$line['ingredient_id']][] = [
                    'order_item_id' => $item->id,
                    'menu_item_name' => $item->menu_item_name,
                    'recipe_id' => $recipe->id,
                    'ordered_quantity' => $item->quantity,
                    'per_serving' => $line['quantity'],
                    'used_quantity' => $line['quantity'] * $item->quantity,
                ];
            }
        }

        if ($usage === []) {
            return;
        }

        $ingredients = Ingredient::query()->whereKey(array_keys($usage))->orderBy('id')->lockForUpdate()->get();

        foreach ($ingredients as $ingredient) {
            $lines = $usage[$ingredient->id];
            $this->recordMovement($ingredient, MovementKind::Preparation, -array_sum(array_column($lines, 'used_quantity')), $actor, [
                'order_id' => $order->id,
                'order_usage' => $lines,
            ]);
        }
    }

    private function currentRecipe(int $menuItemId): ?InventoryRecipe
    {
        return InventoryRecipe::query()->where('menu_item_id', $menuItemId)->latest('id')->lockForUpdate()->first();
    }

    private function recordMovement(Ingredient $ingredient, MovementKind $kind, int $delta, ?User $actor, array $details): void
    {
        $before = $ingredient->on_hand;
        $ingredient->on_hand += $delta;
        $ingredient->stock_version++;
        $ingredient->save();

        InventoryMovement::query()->create([
            'ingredient_id' => $ingredient->id,
            'ingredient_name' => $ingredient->name,
            'base_unit' => $ingredient->base_unit,
            'kind' => $kind,
            'before' => $before,
            'delta' => $delta,
            'after' => $ingredient->on_hand,
            'user_id' => $actor?->id,
            'recorded_by' => $actor?->name,
        ] + $details);
    }

    private function lockSqliteWriter(string $table, int $id): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // Start the write transaction before reading a balance or recipe version.
            DB::table($table)->where('id', $id)->update(['id' => DB::raw('id')]);
        }
    }
}
