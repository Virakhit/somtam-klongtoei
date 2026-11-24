<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\InventoryRecipe;
use App\Models\MenuItem;
use App\Support\InventoryQuantity;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoMenuSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_menus_serve_images_and_have_stock_for_every_recipe_ingredient(): void
    {
        $disk = Storage::fake('local');

        $this->seed(DemoMenuSeeder::class);
        $this->seed(DemoMenuSeeder::class);

        $menus = MenuItem::with('inventoryRecipe')->get();
        $this->assertCount(20, $menus);
        $this->assertDatabaseCount('inventory_recipes', 20);
        $this->assertCount(20, array_unique($menus->pluck('image_path')->all()));
        $ingredients = Ingredient::all()->keyBy('id');
        $receipts = InventoryMovement::all()->keyBy('ingredient_id');
        $this->assertNotEmpty($ingredients);
        $this->assertDatabaseCount('inventory_movements', $ingredients->count());

        foreach ($menus as $menu) {
            $disk->assertExists($menu->image_path);
            $this->get($menu->imageUrl())->assertOk()->assertHeader('Content-Type', 'image/webp');
            $this->assertNotEmpty($menu->inventoryRecipe->lines);

            foreach ($menu->inventoryRecipe->lines as $line) {
                $ingredient = $ingredients[$line['ingredient_id']];
                $this->assertGreaterThan(0, $line['quantity']);
                $this->assertGreaterThanOrEqual($line['quantity'] * 20, $ingredient->on_hand);
                $this->assertSame($ingredient->on_hand, $receipts[$ingredient->id]->after);
            }
        }
    }

    public function test_seed_fills_legacy_recipes_and_preserves_existing_recipe_stock_and_menus(): void
    {
        Storage::fake('local');
        $image = 'som-tam-thai.webp';
        $source = file_get_contents(database_path('seeders/demo-menu/images/'.$image));
        $legacyMenu = new MenuItem(['name' => 'ส้มตำไทย', 'price_satang' => 7500]);
        $legacyMenu->image_path = 'menu-images/'.substr(hash('sha256', $image."\0".$source), 0, 40).'.webp';
        $legacyMenu->save();
        $shopMenu = MenuItem::create(['name' => 'ตำปลาร้า', 'price_satang' => 9900]);
        $deletedMenu = MenuItem::create(['name' => 'ตำปู', 'price_satang' => 7500]);
        $deletedMenu->delete();
        $papaya = Ingredient::create(['name' => 'มะละกอดิบ', 'base_unit' => 'กรัม', 'low_stock_at' => 500000]);
        $papaya->forceFill(['on_hand' => 400000])->save();

        $this->seed(DemoMenuSeeder::class);

        $legacyRecipe = $legacyMenu->refresh()->inventoryRecipe;
        $this->assertContains(['ingredient_id' => $papaya->id, 'quantity' => InventoryQuantity::fromInput('150')], $legacyRecipe->lines);
        $this->assertSame(7500, $legacyMenu->price_satang);
        $customRecipe = InventoryRecipe::create(['menu_item_id' => $legacyMenu->id, 'lines' => []]);

        $this->seed(DemoMenuSeeder::class);

        $this->assertSame($customRecipe->id, $legacyMenu->refresh()->inventoryRecipe->id);
        $this->assertSame([], $legacyMenu->inventoryRecipe->lines);
        $this->assertSame(400000, $papaya->refresh()->on_hand);
        $this->assertSame(500000, $papaya->low_stock_at);
        $this->assertDatabaseMissing('inventory_movements', ['ingredient_id' => $papaya->id]);
        $this->assertNull($shopMenu->refresh()->inventoryRecipe);
        $this->assertSoftDeleted($deletedMenu);
        $this->assertDatabaseCount('menu_items', 20);
        $this->assertDatabaseCount('inventory_recipes', 19);
    }
}
