<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\Table;
use App\Models\User;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackOfficeInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_shop_and_admin_can_open_or_change_inventory(): void
    {
        $index = route('back-office.inventory.index');
        $ingredient = Ingredient::create(['name' => 'มะละกอ', 'base_unit' => 'กรัม']);
        $menu = $this->menu('ตำไทย');

        $this->get($index)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($index)->assertForbidden();
        $employee = $this->user(BackOfficeRole::Employee);
        $this->actingAs($employee)->get(route('back-office.employee'))->assertOk()->assertDontSee($index);
        $this->get($index)->assertForbidden();
        $this->get(route('back-office.inventory.history'))->assertForbidden();
        $this->get(route('back-office.inventory.recipes.edit', $menu))->assertForbidden();
        $this->postJson(route('back-office.inventory.ingredients.store'))->assertForbidden();
        $this->putJson(route('back-office.inventory.ingredients.update', $ingredient))->assertForbidden();
        $this->postJson($this->stockUrl($ingredient, 'receipt'), $this->stockEntry('100'))->assertForbidden();
        $this->putJson(route('back-office.inventory.recipes.update', $menu))->assertForbidden();

        foreach ([BackOfficeRole::Shop, BackOfficeRole::Admin] as $role) {
            $this->actingAs($this->user($role))->get(route($role->dashboardRoute()))->assertOk()->assertSee($index);
            $this->get($index)->assertOk()->assertSee('สต๊อกวัตถุดิบและสูตรอาหาร');
            $this->get(route('back-office.inventory.ingredients.create'))->assertOk()->assertSee('หน่วยฐาน');
            $this->get(route('back-office.inventory.stock.form', [$ingredient, 'receipt']))->assertOk()->assertSee('บันทึกรับเข้า');
            $this->get(route('back-office.inventory.recipes.edit', $menu))->assertOk()->assertSee('ตำไทย');
        }

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop, 'must_change_password' => true]))
            ->get($index)->assertRedirect(route('back-office.password.change'));
    }

    public function test_receipts_counts_and_adjustments_keep_exact_balances_and_auditable_history(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-23T07:45:00Z'));
        $manager = $this->user(BackOfficeRole::Shop);
        $this->actingAs($manager);
        $index = route('back-office.inventory.index');
        $this->post(route('back-office.inventory.ingredients.store'), [
            'name' => 'มะละกอ', 'base_unit' => 'กรัม', 'low_stock_at' => '10.5',
        ])->assertRedirect($index);
        $ingredient = Ingredient::where('name', 'มะละกอ')->firstOrFail();
        $this->get($index.'?stock=low')->assertOk()->assertSee('มะละกอ');
        $edit = route('back-office.inventory.ingredients.update', $ingredient);
        $this->get(route('back-office.inventory.ingredients.edit', $ingredient))->assertOk()->assertSee('กรัม');
        $this->putJson($edit, ['name' => 'มะละกอ', 'base_unit' => 'กก.', 'low_stock_at' => '20'])->assertJsonValidationErrors('base_unit');
        $this->put($edit, ['name' => 'มะละกอดิบ', 'low_stock_at' => '10.5'])->assertRedirect($index);
        $this->assertSame('กรัม', $ingredient->refresh()->base_unit);

        $receipt = $this->stockUrl($ingredient, 'receipt');
        $count = $this->stockUrl($ingredient, 'count');
        $adjustment = $this->stockUrl($ingredient, 'adjustment');
        $history = route('back-office.inventory.history', ['ingredient' => $ingredient->id]);
        $delivery = $this->stockEntry('100.2501', ['reference' => 'ใบส่งของ 027']);
        $this->post($receipt, $delivery)->assertRedirect($history);
        $this->post($receipt, $delivery)->assertRedirect($history);
        $this->postJson($receipt, array_replace($delivery, ['quantity' => '100.2502']))->assertConflict();
        $this->postJson($receipt, $this->stockEntry('1.00001'))->assertJsonValidationErrors('quantity');
        $this->postJson($receipt, $this->stockEntry('-1'))->assertJsonValidationErrors('quantity');
        $this->assertSame(1002501, $ingredient->refresh()->on_hand);
        $this->assertSame(1, $ingredient->stock_version);

        $recount = $this->stockEntry('27.5001', ['stock_version' => 1, 'reason' => 'นับก่อนปิดร้าน']);
        $this->post($receipt, $this->stockEntry('1'))->assertRedirect($history);
        $this->postJson($count, $recount)->assertUnprocessable()->assertJsonValidationErrors('stock_version');
        $recount['stock_version'] = 2;
        $this->post($count, $recount)->assertRedirect($history);
        $this->post($count, $recount)->assertRedirect($history);
        $this->assertSame(275001, $ingredient->refresh()->on_hand);
        $this->assertDatabaseHas('inventory_movements', ['kind' => 'count', 'before' => 1012501, 'delta' => -737500, 'after' => 275001]);

        $change = $this->stockEntry('-5.25', ['stock_version' => 2, 'reason' => 'คัดส่วนเสียออก']);
        $this->postJson($adjustment, $change)->assertJsonValidationErrors('stock_version');
        $change['stock_version'] = 3;
        $this->postJson($adjustment, array_replace($change, ['reason' => null]))->assertJsonValidationErrors('reason');
        $this->post($adjustment, $change)->assertRedirect($history);
        $this->assertSame(222501, $ingredient->refresh()->on_hand);
        $this->assertSame(4, $ingredient->stock_version);
        $this->assertDatabaseCount('inventory_movements', 4);
        $this->assertDatabaseHas('inventory_movements', ['kind' => 'adjustment', 'user_id' => $manager->id, 'delta' => -52500, 'after' => 222501]);
        $this->get($history)->assertOk()->assertSee('ใบส่งของ 027')->assertSee($manager->name)
            ->assertSee('23/11/2026 14:45:00')->assertSee('คัดส่วนเสียออก')->assertSee('นับก่อนปิดร้าน');
        $this->get($index.'?stock=low')->assertOk()->assertDontSee('มะละกอดิบ');
    }

    public function test_recipe_replays_validation_and_concurrent_edits(): void
    {
        $this->actingAs($this->user(BackOfficeRole::Admin));
        $ingredient = Ingredient::create(['name' => 'น้ำปลา', 'base_unit' => 'มล.']);
        $menu = $this->menu('น้ำจิ้ม');
        $save = route('back-office.inventory.recipes.update', $menu);
        $index = route('back-office.inventory.recipes.index');
        $line = ['ingredient_id' => $ingredient->id, 'quantity' => '10.0001'];
        $this->putJson($save, ['recipe_version' => 0, 'lines' => [$line, $line]])->assertJsonValidationErrors('lines.1.ingredient_id');
        $this->putJson($save, ['recipe_version' => 0, 'lines' => [['ingredient_id' => $ingredient->id]]])->assertJsonValidationErrors('lines.0.quantity');
        $this->putJson($save, ['recipe_version' => 0, 'lines' => [array_replace($line, ['quantity' => '0.00001'])]])
            ->assertJsonValidationErrors('lines.0.quantity');
        $this->put($save, ['recipe_version' => 0, 'lines' => [$line, ['ingredient_id' => '', 'quantity' => '']]])->assertRedirect($index);
        $this->put($save, ['recipe_version' => 0, 'lines' => [$line]])->assertRedirect($index);
        $current = $menu->inventoryRecipe;
        $this->assertSame([['ingredient_id' => $ingredient->id, 'quantity' => 100001]], $current->lines);
        $this->assertDatabaseCount('inventory_recipes', 1);
        $this->putJson($save, ['recipe_version' => 0, 'lines' => []])->assertJsonValidationErrors('recipe_version');
        $this->get($index)->assertOk()->assertSee('วัตถุดิบ 1 ชนิด');
        $this->get(route('back-office.inventory.recipes.edit', $menu))->assertOk()->assertSee('10.0001');
        $this->put($save, ['recipe_version' => $current->id])->assertRedirect($index);
        $this->get($index)->assertOk()->assertSee('ยังไม่มีสูตร');
    }

    public function test_menu_and_inventory_forms_share_the_recipe_without_overwriting_concurrent_changes(): void
    {
        $manager = $this->user(BackOfficeRole::Shop);
        $ingredient = Ingredient::create(['name' => 'มะละกอ', 'base_unit' => 'กรัม']);
        $index = route('back-office.menu.index');
        $store = route('back-office.menu.store');
        $menuData = ['name' => 'ตำไทย', 'price' => '65'];
        $lines = [['ingredient_id' => $ingredient->id, 'quantity' => '150.5']];

        $this->actingAs($manager)->get($index)->assertOk()->assertSee('มะละกอ (กรัม)');
        $this->postJson($store, $menuData + ['lines' => $lines])->assertJsonValidationErrors('recipe_version');
        $this->assertDatabaseCount('menu_items', 0);
        $this->post($store, $menuData + ['recipe_version' => 0, 'lines' => $lines])->assertRedirect($index);

        $menu = MenuItem::query()->sole();
        $recipe = $menu->inventoryRecipe;
        $edit = route('back-office.menu.edit', $menu);
        $update = route('back-office.menu.update', $menu);
        $inventoryEdit = route('back-office.inventory.recipes.edit', $menu);
        $this->get($index)->assertOk()->assertSee($inventoryEdit)->assertSee('สูตรใช้วัตถุดิบ 1 ชนิด');
        $this->get($edit)->assertOk()->assertSee('150.5');
        $this->get($inventoryEdit)->assertOk()->assertSee($edit)->assertSee('150.5');
        $this->put($update, $menuData)->assertRedirect($index);
        $this->assertSame($recipe->id, $menu->fresh()->inventoryRecipe->id);

        $this->put(route('back-office.inventory.recipes.update', $menu), [
            'recipe_version' => $recipe->id,
            'lines' => [['ingredient_id' => $ingredient->id, 'quantity' => '120']],
        ])->assertRedirect();
        $this->putJson($update, [
            'name' => 'ตำไทยสูตรใหม่', 'price' => '70', 'recipe_version' => $recipe->id,
        ])->assertJsonValidationErrors('recipe_version');
        $menu->refresh();
        $this->assertSame('ตำไทย', $menu->name);
        $this->assertSame(6500, $menu->price_satang);
        $this->get($edit)->assertOk()->assertSee('value="120"', false);

        $this->put($update, $menuData + ['recipe_version' => $menu->inventoryRecipe->id])->assertRedirect($index);
        $this->assertSame([], $menu->fresh()->inventoryRecipe->lines);
        $this->get($index)->assertOk()->assertSee('กำหนดสูตรวัตถุดิบ');
    }

    public function test_preparing_qr_and_staff_orders_posts_snapshots_once_and_cancellation_does_not_restock(): void
    {
        $owner = $this->user(BackOfficeRole::Shop);
        $cook = $this->user(BackOfficeRole::Employee);
        $papaya = Ingredient::create(['name' => 'มะละกอ', 'base_unit' => 'กรัม']);
        $fishSauce = Ingredient::create(['name' => 'น้ำปลา', 'base_unit' => 'มล.']);
        $somtam = $this->menu('ตำไทย');
        $salad = $this->menu('ตำปู');
        $noRecipe = $this->menu('ข้าวเหนียว');
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบสต๊อก']));
        $items = static fn (MenuItem $menu, int $quantity): array => ['menu_item_id' => $menu->id, 'quantity' => $quantity];

        $this->actingAs($owner)->post($this->stockUrl($papaya, 'receipt'), $this->stockEntry('200'))->assertRedirect();
        $this->post($this->stockUrl($fishSauce, 'receipt'), $this->stockEntry('40'))->assertRedirect();
        $this->put(route('back-office.menu.update', $somtam), [
            'name' => $somtam->name, 'price' => '60', 'recipe_version' => 0,
            'lines' => [
                ['ingredient_id' => $papaya->id, 'quantity' => '150.5'],
                ['ingredient_id' => $fishSauce->id, 'quantity' => '2.125'],
            ],
        ])->assertRedirect();
        $this->put(route('back-office.inventory.recipes.update', $salad), ['recipe_version' => 0, 'lines' => [
            ['ingredient_id' => $papaya->id, 'quantity' => '12.25'],
        ]])->assertRedirect();

        $qrOrder = $this->postJson(route('ordering.orders.store', $round->qr_token), [
            'request_id' => (string) Str::uuid(), 'items' => [$items($somtam, 2), $items($salad, 3), $items($noRecipe, 9)],
        ])->assertCreated()->json('id');
        $staffOrderUrl = route('back-office.orders.store', $round);
        $staffOrder = $this->actingAs($cook)->postJson($staffOrderUrl, [
            'request_id' => (string) Str::uuid(), 'items' => [$items($somtam, 3)],
        ])->assertCreated()->json('id');
        $cancelledEarly = $this->postJson($staffOrderUrl, [
            'request_id' => (string) Str::uuid(), 'items' => [$items($somtam, 1)],
        ])->assertCreated()->json('id');
        $advance = fn (int $orderId, string $status) => $this->patchJson(route('back-office.orders.update', $orderId), ['status' => $status]);
        $advance($cancelledEarly, 'accepted')->assertOk();
        $this->actingAs($owner)->patch(route('back-office.orders.cancel', $cancelledEarly))->assertRedirect();
        $advance($cancelledEarly, 'preparing')->assertConflict();
        $this->assertDatabaseCount('inventory_movements', 2);

        $this->actingAs($cook);
        $advance($qrOrder, 'accepted')->assertOk();
        $this->assertSame(2000000, $papaya->refresh()->on_hand);
        $advance($qrOrder, 'preparing')->assertOk()->assertJsonPath('changed', true);
        $this->actingAs($owner);
        $advance($qrOrder, 'preparing')->assertOk()->assertJsonPath('changed', false);
        $this->assertDatabaseHas('inventory_movements', ['order_id' => $qrOrder, 'kind' => 'preparation', 'ingredient_id' => $papaya->id, 'user_id' => $cook->id, 'delta' => -3377500, 'after' => -1377500]);
        $this->assertSame(357500, $fishSauce->refresh()->on_hand);
        $movement = InventoryMovement::where('order_id', $qrOrder)->where('ingredient_id', $papaya->id)->firstOrFail();
        $this->assertSame([1505000, 122500], array_column($movement->order_usage, 'per_serving'));
        $this->assertSame([3010000, 367500], array_column($movement->order_usage, 'used_quantity'));

        $this->put(route('back-office.inventory.recipes.update', $somtam), ['recipe_version' => $somtam->inventoryRecipe->id, 'lines' => [
            ['ingredient_id' => $papaya->id, 'quantity' => '25'],
        ]])->assertRedirect();
        $advance($qrOrder, 'ready')->assertOk();
        $this->patch(route('back-office.orders.cancel', $qrOrder))->assertRedirect();
        $this->assertSame(-1377500, $papaya->refresh()->on_hand);
        $this->assertSame(2, InventoryMovement::where('order_id', $qrOrder)->count());
        $this->assertSame(-3377500, $movement->refresh()->delta);
        $advance($staffOrder, 'accepted')->assertOk();
        $advance($staffOrder, 'preparing')->assertOk();
        $advance($staffOrder, 'ready')->assertOk();
        $this->assertSame(-2127500, $papaya->refresh()->on_hand);
        $this->assertDatabaseMissing('inventory_movements', ['order_id' => $cancelledEarly]);
        $this->assertDatabaseCount('inventory_movements', 5);
        $this->get(route('back-office.inventory.index', ['stock' => 'short']))->assertOk()->assertSee('ขาดสต๊อก')->assertSee('-212.75');
        $this->get(route('back-office.inventory.history', ['ingredient' => $papaya->id, 'kind' => 'preparation']))
            ->assertOk()->assertSee('ออเดอร์ #'.$qrOrder)->assertSee($cook->name)->assertSee('ใช้ 301 กรัม')->assertDontSee('ข้าวเหนียว');
    }

    private function user(BackOfficeRole $role): User
    {
        return User::factory()->create(['back_office_role' => $role]);
    }

    private function menu(string $name): MenuItem
    {
        return MenuItem::create(['name' => $name, 'price_satang' => 6000, 'is_available' => true]);
    }

    private function stockUrl(Ingredient $ingredient, string $kind): string
    {
        return route('back-office.inventory.stock.store', [$ingredient, $kind]);
    }

    private function stockEntry(string $quantity, array $fields = []): array
    {
        return $fields + ['quantity' => $quantity, 'request_id' => (string) Str::uuid()];
    }
}
