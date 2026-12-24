<?php

namespace App\Services;

use App\Enums\InventoryMovementKind as MovementKind;
use App\Enums\OrderStatus;
use App\Enums\StockShortageMode;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\InventoryRecipe;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ShopSetting;
use App\Models\TableSession;
use App\Models\User;
use App\Support\InventoryQuantity;
use Illuminate\Support\Collection;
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

    /** @return list<int> Menu IDs without enough stock for one serving. */
    public function menuIdsShortOnStock(): array
    {
        $menus = MenuItem::query()->available()->whereHas('inventoryRecipe')
            ->with('inventoryRecipe')->get(['id']);
        $recipes = $menus->pluck('inventoryRecipe', 'id');
        $ingredients = $this->ingredients($recipes->flatMap(fn (InventoryRecipe $recipe) => array_column($recipe->lines, 'ingredient_id'))->all());

        return $menus->filter(fn (MenuItem $menu) => $this->shortages(
            $this->usage([['menu_item_id' => $menu->id, 'quantity' => 1]], $recipes),
            $ingredients,
        ) !== [])->modelKeys();
    }

    /** @param Collection<int, Order> $orders Orders with items loaded for the staff queue. */
    public function shortagesForOrders(Collection $orders): array
    {
        $lines = $orders->filter(fn (Order $order) => $order->status->isAwaitingPreparation())
            ->mapWithKeys(fn (Order $order) => [$order->id => $this->preparationLines($order->items)]);
        $recipes = MenuItem::withTrashed()->whereKey($lines->flatten(1)->pluck('menu_item_id')->unique()->all())
            ->with('inventoryRecipe')->get(['id'])->pluck('inventoryRecipe', 'id');
        $usage = $lines->map(fn (array $items) => $this->usage($items, $recipes));
        $ingredients = $this->ingredients($usage->flatMap(fn (array $lines) => array_keys($lines))->all());

        return $usage->map(fn (array $lines) => $this->shortages($lines, $ingredients))->all();
    }

    /** The caller holds the session lock and an open transaction for the order. */
    public function ensureStockFor(array $lines): void
    {
        $usage = $this->usageWithLockedRecipes($lines);
        $this->ensureNoShortages($usage, $this->ingredients(array_keys($usage), lock: true));
    }

    public function ensureStockForAcceptance(Order $order): void
    {
        $this->ensureStockFor($this->preparationLines($order->items()->orderBy('id')->get()));
    }

    /** Read inside the checkout transaction while the round is locked. */
    public function checkoutStockWarning(TableSession $round): ?string
    {
        if ($round->isPickup() || ShopSetting::stockShortageMode() !== StockShortageMode::PauseSales) {
            return null;
        }

        $items = OrderItem::query()->needsPreparation()->whereHas('order', fn ($orders) => $orders
            ->whereBelongsTo($round)->whereIn('status', [OrderStatus::Pending, OrderStatus::Accepted]))->get();
        $usage = $this->usageWithLockedRecipes($this->preparationLines($items));
        $shortages = $this->shortages($usage, $this->ingredients(array_keys($usage), lock: true));

        return $shortages === [] ? null : 'ยังรับชำระไม่ได้ · '.implode(' · ', $shortages).' กรุณาเติมวัตถุดิบหรือปรับรายการในบิล';
    }

    /** Called within the order transition transaction, with the order already locked. */
    public function deductForPreparation(Order $order, ?User $actor, bool $requireStock): void
    {
        $usage = $this->usageWithLockedRecipes($this->preparationLines($order->items()->orderBy('id')->get()));
        $ingredients = $this->ingredients(array_keys($usage), lock: true);
        if ($requireStock) {
            $this->ensureNoShortages($usage, $ingredients);
        }

        foreach ($ingredients as $ingredient) {
            $lines = $usage[$ingredient->id];
            $this->recordMovement($ingredient, MovementKind::Preparation, -array_sum(array_column($lines, 'used_quantity')), $actor, [
                'order_id' => $order->id,
                'order_usage' => $lines,
            ]);
        }
    }

    private function preparationLines(Collection $items): array
    {
        return $items->filter(fn (OrderItem $item) => $item->menu_item_id !== null && $item->preparationQuantity() > 0)
            ->map(fn (OrderItem $item) => [
                'order_item_id' => $item->id,
                'menu_item_id' => $item->menu_item_id,
                'menu_item_name' => $item->menu_item_name,
                'quantity' => $item->preparationQuantity(),
            ])->all();
    }

    private function usageWithLockedRecipes(array $lines): array
    {
        $menus = MenuItem::withTrashed()->whereKey(array_unique(array_column($lines, 'menu_item_id')))
            ->orderBy('id')->lockForUpdate()->pluck('id');
        $recipes = $menus->mapWithKeys(fn (int $id) => [$id => $this->currentRecipe($id)]);

        return $this->usage($lines, $recipes);
    }

    private function usage(array $items, Collection $recipes): array
    {
        $usage = [];

        foreach ($items as $item) {
            $recipe = $recipes->get($item['menu_item_id']);

            foreach ($recipe?->lines ?? [] as $line) {
                $usage[$line['ingredient_id']][] = [
                    'order_item_id' => $item['order_item_id'] ?? null,
                    'menu_item_name' => $item['menu_item_name'] ?? null,
                    'recipe_id' => $recipe->id,
                    'ordered_quantity' => $item['quantity'],
                    'per_serving' => $line['quantity'],
                    'used_quantity' => $line['quantity'] * $item['quantity'],
                ];
            }
        }

        return $usage;
    }

    private function ingredients(array $ids, bool $lock = false): Collection
    {
        return Ingredient::query()->whereKey(array_unique($ids))->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('id');
    }

    private function shortages(array $usage, Collection $ingredients): array
    {
        $shortages = [];
        foreach ($usage as $ingredientId => $lines) {
            $ingredient = $ingredients->get($ingredientId);
            if ($ingredient === null) {
                continue;
            }

            $needed = array_sum(array_column($lines, 'used_quantity'));
            $missing = $needed - max(0, $ingredient->on_hand);
            if ($missing > 0) {
                $shortages[] = $ingredient->name.' ขาด '.InventoryQuantity::display($missing).' '.$ingredient->base_unit;
            }
        }

        return $shortages;
    }

    private function ensureNoShortages(array $usage, Collection $ingredients): void
    {
        $shortages = $this->shortages($usage, $ingredients);
        if ($shortages !== []) {
            throw ValidationException::withMessages(['stock' => 'วัตถุดิบไม่พอ · '.implode(' · ', $shortages)]);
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
