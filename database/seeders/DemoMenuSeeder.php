<?php

namespace Database\Seeders;

use App\Enums\InventoryMovementKind;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\InventoryService;
use App\Support\InventoryQuantity;
use App\Support\InventoryRecipeInput;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoMenuSeeder extends Seeder
{
    private const DIRECTORY = __DIR__.'/demo-menu';

    public function run(InventoryService $inventory): void
    {
        $menu = json_decode(File::get(self::DIRECTORY.'/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
        $units = json_decode(File::get(self::DIRECTORY.'/ingredients.json'), true, flags: JSON_THROW_ON_ERROR);
        $quantityPerSet = [];

        foreach ($menu as $dish) {
            foreach ($dish['recipe'] as $name => $quantity) {
                $quantityPerSet[$name] = ($quantityPerSet[$name] ?? 0) + InventoryQuantity::fromInput((string) $quantity);
            }
        }

        Cache::lock('seed:demo-menu', 120)->block(10, function () use ($menu, $units, $quantityPerSet, $inventory): void {
            DB::transaction(fn () => $this->seedMenu($menu, $units, $quantityPerSet, $inventory), 3);
        });
    }

    private function seedMenu(array $menu, array $units, array $quantityPerSet, InventoryService $inventory): void
    {
        $disk = Storage::disk('local');
        $existing = MenuItem::withTrashed()
            ->whereIn('name', array_column($menu, 'name'))
            ->orderBy('id')->lockForUpdate()->get()->groupBy('name');
        $ingredients = [];

        foreach ($menu as $dish) {
            $image = File::get(self::DIRECTORY.'/images/'.$dish['image']);
            $filename = substr(hash('sha256', $dish['image']."\0".$image), 0, 40).'.webp';
            $path = 'menu-images/'.$filename;

            // The original seeder used this photo path, which identifies its same-named menus.
            $matches = $existing->get($dish['name']);
            $item = $matches?->first(fn (MenuItem $item) => ! $item->trashed() && $item->image_path === $path);
            if ($matches !== null && $item === null) {
                continue;
            }

            if (! $disk->fileExists($path) && ! $disk->put($path, $image)) {
                throw new RuntimeException('Unable to store the demo photo for '.$dish['name']);
            }

            if ($item === null) {
                $item = new MenuItem([
                    'name' => $dish['name'],
                    'description' => $dish['description'],
                    'category' => $dish['category'],
                    'price_satang' => $dish['price_satang'],
                    'is_available' => true,
                ]);
                $item->image_path = $path;
                $item->save();
            }

            if ($item->inventoryRecipe !== null) {
                continue;
            }

            $lines = [];
            foreach ($dish['recipe'] as $name => $quantity) {
                $ingredients[$name] ??= $this->seedIngredient($name, $units[$name], $quantityPerSet[$name], $inventory);
                $lines[] = ['ingredient_id' => $ingredients[$name]->id, 'quantity' => $quantity];
            }

            $inventory->saveRecipe($item, InventoryRecipeInput::normalizeLines($lines), 0, null);
        }
    }

    private function seedIngredient(string $name, string $unit, int $quantityPerSet, InventoryService $inventory): Ingredient
    {
        $ingredient = Ingredient::query()->firstOrCreate(['name' => $name], [
            'base_unit' => $unit,
            'low_stock_at' => $quantityPerSet * 3,
        ]);

        if ($ingredient->base_unit !== $unit) {
            throw new RuntimeException("หน่วยของ {$name} ในสต๊อกคือ {$ingredient->base_unit} แต่สูตรตัวอย่างใช้ {$unit}");
        }

        if ($ingredient->wasRecentlyCreated) {
            $inventory->postManual(
                $ingredient, InventoryMovementKind::Receipt, $quantityPerSet * 20, null,
                (string) Str::uuid(), 'ยอดรับเข้าตั้งต้นสำหรับเมนูตัวอย่าง', 'DemoMenuSeeder', null,
            );
        }

        return $ingredient;
    }
}
