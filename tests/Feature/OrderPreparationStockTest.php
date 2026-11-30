<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemCancellation;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderPreparationStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_early_and_late_adjustments_on_one_order_keep_exact_preparation_and_billing_quantities(): void
    {
        $shop = $this->shop();
        $round = $this->round();
        $ingredient = Ingredient::create(['name' => 'มะละกอ', 'base_unit' => 'กรัม']);
        $main = $this->menu('ตำไทยทดสอบ', $ingredient, '1.25');
        $removed = $this->menu('ตำปูทดสอบ', $ingredient, '2.125');
        $fullyRemoved = $this->menu('ตำแตงทดสอบ', $ingredient, '3');
        $this->receive($ingredient, '10');

        $order = Order::findOrFail($this->postJson(route('ordering.orders.store', $round->qr_token), $this->payload([
            [$main, 2], [$removed, 1],
        ]))->assertCreated()->json('id'));
        $emptyOrder = Order::findOrFail($this->postJson(route('back-office.orders.store', $round), $this->payload([
            [$fullyRemoved, 1],
        ]))->assertCreated()->json('id'));
        $item = $order->items()->whereBelongsTo($main, 'menuItem')->sole();
        $removedItem = $order->items()->whereBelongsTo($removed, 'menuItem')->sole();

        $this->advance($order, 'accepted')->assertOk();
        $early = $this->adjustmentUrl($round, $item);
        $this->post($early)->assertSessionHasNoErrors();
        $this->post($early)->assertSessionHasNoErrors();
        $this->post($this->adjustmentUrl($round, $removedItem))->assertSessionHasNoErrors();
        $this->getJson(route('back-office.orders.notifications'))->assertJsonPath('count', 1);
        $this->post($this->adjustmentUrl($round, $emptyOrder->items()->sole()))->assertSessionHasNoErrors();
        $this->getJson(route('back-office.orders.notifications'))->assertExactJson(['count' => 0, 'latest_url' => null]);
        $this->getJson(route('back-office.front-alerts.index'))->assertJsonPath('orders.items', [])->assertJsonPath('orders.count', 0);
        $this->get(route('back-office.kitchen.index'))->assertOk()
            ->assertSee('×1')->assertSee($main->name)->assertDontSee('×2')
            ->assertDontSee($removed->name)->assertDontSee('data-order-id="'.$emptyOrder->id.'"', false);

        $late = $this->adjustmentUrl($round, $item);
        $this->advance($order, 'preparing')->assertOk()->assertJsonPath('changed', true);
        $this->advance($order, 'preparing')->assertOk()->assertJsonPath('changed', false);
        $this->post($late)->assertSessionHasNoErrors();
        $this->post($late)->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(0, $item->chargedQuantity());
        $this->assertSame(1, $item->preparationQuantity());
        $this->assertSame([true, false], OrderItemCancellation::where('order_item_id', $item->id)->orderBy('id')->get()->pluck('before_preparation')->all());
        $movement = InventoryMovement::where('order_id', $order->id)->sole();
        $this->assertSame(-12500, $movement->delta);
        $this->assertSame(87500, $ingredient->refresh()->on_hand);
        $this->assertSame([$item->id], array_column($movement->order_usage, 'order_item_id'));
        $this->assertSame([1], array_column($movement->order_usage, 'ordered_quantity'));
        $this->assertSame([12500], array_column($movement->order_usage, 'used_quantity'));
        $this->assertDatabaseMissing('inventory_movements', ['order_id' => $emptyOrder->id]);
        $this->get(route('back-office.kitchen.index'))->assertOk()->assertSee('×1')->assertSee($main->name)->assertDontSee($removed->name);
        $this->get(route('back-office.payments.index', ['session' => $round->id]))->assertOk()
            ->assertSee('ก่อนเริ่มทำ')->assertSee('หลังเริ่มทำ');
        $this->assertSame($shop->id, $movement->user_id);
    }

    public function test_upgrade_backfills_unstarted_adjustments_and_preserves_historical_preparation(): void
    {
        $this->shop();
        $round = $this->round();
        $ingredient = Ingredient::create(['name' => 'มะนาว', 'base_unit' => 'ลูก']);
        $menu = $this->menu('ตำมะนาว', $ingredient, '2');
        $this->receive($ingredient, '20');
        $url = route('back-office.orders.store', $round);
        $started = Order::findOrFail($this->postJson($url, $this->payload([[$menu, 2]]))->assertCreated()->json('id'));
        $waiting = Order::findOrFail($this->postJson($url, $this->payload([[$menu, 2]]))->assertCreated()->json('id'));
        $this->advance($started, 'accepted')->assertOk();
        $this->advance($started, 'preparing')->assertOk();
        $this->advance($waiting, 'accepted')->assertOk();

        $migration = require database_path('migrations/2026_11_27_100300_track_order_item_preparation_cancellations.php');
        $migration->down();
        foreach ([$started, $waiting] as $order) {
            $item = $order->items()->sole();
            DB::table('order_items')->where('id', $item->id)->update(['cancelled_quantity' => 1]);
            DB::table('order_item_cancellations')->insert([
                'table_session_id' => $round->id, 'order_item_id' => $item->id,
                'request_id' => (string) Str::uuid(), 'quantity' => 1, 'reason' => 'missing',
            ]);
        }
        $migration->up();

        $this->assertSame(2, $started->items()->sole()->preparationQuantity());
        $this->assertSame(1, $waiting->items()->sole()->preparationQuantity());
        $this->assertSame([null, true], OrderItemCancellation::orderBy('id')->get()->pluck('before_preparation')->all());
        $this->advance($waiting, 'preparing')->assertOk();
        $this->assertSame([-40000, -20000], InventoryMovement::whereNotNull('order_id')->orderBy('id')->get()->pluck('delta')->all());
        $this->assertSame(140000, $ingredient->refresh()->on_hand);
    }

    public function test_payment_rechecks_total_unprepared_stock_and_allows_adjustment_before_retry(): void
    {
        $this->shop();
        $round = $this->round();
        $ingredient = Ingredient::create(['name' => 'มะนาว', 'base_unit' => 'ลูก']);
        $menu = $this->menu('ตำมะนาว', $ingredient);
        $this->changeMode('pause_sales');
        $this->receive($ingredient, '2');
        $store = route('back-office.orders.store', $round);
        $first = $this->postJson($store, $this->payload([[$menu, 1]]))->assertCreated()->json('id');
        $second = $this->postJson($store, $this->payload([[$menu, 1]]))->assertCreated()->json('id');
        $this->advance($first, 'accepted')->assertOk();

        $page = route('back-office.payments.index', ['session' => $round->id]);
        $quote = $this->get($page)->assertOk()->assertSee('id="payment-confirm"', false)->viewData('quote');
        $confirm = route('back-office.payments.confirm', $round);
        $this->adjustStock($ingredient, '-1');
        $this->get($page)->assertOk()->assertSee('มะนาว ขาด 1 ลูก')->assertDontSee('id="payment-confirm"', false);
        $this->post($confirm, ['quote_version' => $quote->version(), 'received_baht' => '120'])
            ->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 0);

        $this->post($this->adjustmentUrl($round, Order::findOrFail($second)->items()->sole()))->assertSessionHasNoErrors();
        $this->advance($first, 'preparing')->assertOk();
        $quote = $this->get($page)->assertOk()->assertSee('id="payment-confirm"', false)->viewData('quote');
        $this->post($confirm, ['quote_version' => $quote->version(), 'received_baht' => '60'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $round->id, 'net_satang' => 6000]);
    }

    #[DataProvider('orderSources')]
    public function test_pause_policy_rechecks_orders_from_stale_menus_and_after_inventory_changes(string $source): void
    {
        $this->shop();
        $round = $this->round();
        [$catalogUrl, $storeUrl] = $this->orderUrls($source, $round);
        $ingredient = Ingredient::create(['name' => 'มะละกอทดสอบ', 'base_unit' => 'กรัม']);
        $first = $this->menu('ตำกินกับข้าวเหนียว', $ingredient, '6');
        $second = $this->menu('ตำข้าวโพดหวาน', $ingredient, '7');
        $noRecipe = $this->menu('ข้าวเหนียวร้อน');
        $this->changeMode('pause_sales');

        $this->get($catalogUrl)->assertOk()->assertDontSee($first->name)->assertDontSee($second->name)->assertSee($noRecipe->name);
        $noRecipeOrder = $this->postJson($storeUrl, $this->payload([[$noRecipe, 1]]))->assertCreated()->json('id');
        $this->advance($noRecipeOrder, 'accepted')->assertOk();
        $this->advance($noRecipeOrder, 'preparing')->assertOk();
        $this->assertDatabaseMissing('inventory_movements', ['order_id' => $noRecipeOrder]);

        $this->receive($ingredient, '10');
        $this->get($catalogUrl)->assertOk()->assertSee($first->name)->assertSee($second->name);
        $payload = $this->payload([[$first, 1], [$second, 1]]);
        $error = 'วัตถุดิบไม่พอ · มะละกอทดสอบ ขาด 3 กรัม';
        $this->postJson($storeUrl, $payload)->assertUnprocessable()->assertJsonPath('errors.stock.0', $error);
        $this->assertDatabaseCount('orders', 1);

        $this->receive($ingredient, '3');
        $id = $this->postJson($storeUrl, $payload)->assertCreated()->json('id');
        $this->adjustStock($ingredient, '-3');
        $this->postJson($storeUrl, $payload)->assertOk()->assertJsonPath('replayed', true)->assertJsonPath('id', $id);
        $this->advance($id, 'accepted')->assertUnprocessable()->assertJsonPath('errors.stock.0', $error);
        $this->assertDatabaseHas('orders', ['id' => $id, 'status' => 'pending']);
        $this->get(route('back-office.kitchen.index'))->assertOk()->assertSee('มะละกอทดสอบ ขาด 3 กรัม')->assertSee('data-stock-blocked', false);

        $this->receive($ingredient, '3');
        $this->advance($id, 'accepted')->assertOk();
        $this->adjustStock($ingredient, '-3');
        $this->advance($id, 'preparing')->assertUnprocessable()->assertJsonPath('errors.stock.0', $error);
        $this->assertDatabaseHas('orders', ['id' => $id, 'status' => 'accepted']);
        $this->assertDatabaseMissing('inventory_movements', ['order_id' => $id]);

        $this->receive($ingredient, '3');
        $this->advance($id, 'preparing')->assertOk()->assertJsonPath('changed', true);
        $this->advance($id, 'preparing')->assertOk()->assertJsonPath('changed', false);
        $this->assertDatabaseHas('inventory_movements', ['order_id' => $id, 'delta' => -130000, 'after' => 0]);
        $this->get($catalogUrl)->assertOk()->assertDontSee($first->name)->assertSee($noRecipe->name);
        $this->postJson($storeUrl, $this->payload([[$first, 1]]))->assertUnprocessable()->assertJsonValidationErrors('stock');
    }

    #[DataProvider('orderSources')]
    public function test_manual_policy_warns_staff_and_keeps_all_intake_routes_open(string $source): void
    {
        $this->shop();
        $round = $this->round();
        [$catalogUrl, $storeUrl] = $this->orderUrls($source, $round);
        $ingredient = Ingredient::create(['name' => 'น้ำปลาร้า', 'base_unit' => 'มล.']);
        $menu = $this->menu('ตำปลาร้าทดสอบ', $ingredient, '2.5');
        $this->changeMode('check_manually');

        $this->get($catalogUrl)->assertOk()->assertSee($menu->name);
        $id = $this->postJson($storeUrl, $this->payload([[$menu, 2]]))->assertCreated()->json('id');
        $this->get(route('back-office.kitchen.index'))->assertOk()->assertSee('น้ำปลาร้า ขาด 5 มล.')
            ->assertSee('ตรวจของแล้ว · รับออเดอร์')->assertDontSee('data-stock-blocked', false);
        $queue = $source === 'pickup' ? route('back-office.pickups.show', $id) : route('back-office.orders.index', ['table_session_id' => $round->id]);
        $this->get($queue)->assertOk()->assertSee('น้ำปลาร้า ขาด 5 มล.')->assertSee('ตรวจของแล้ว · รับออเดอร์');
        $this->advance($id, 'accepted')->assertOk();
        $this->advance($id, 'preparing')->assertOk();
        $this->assertDatabaseHas('inventory_movements', ['order_id' => $id, 'delta' => -50000, 'after' => -50000]);
    }

    public static function orderSources(): array
    {
        return ['QR' => ['qr'], 'Mobile POS' => ['pos'], 'pickup' => ['pickup']];
    }

    private function shop(): User
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $this->actingAs($shop);

        return $shop;
    }

    private function round(): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบคิวและสต็อก']));
    }

    private function menu(string $name, ?Ingredient $ingredient = null, string $perServing = '1'): MenuItem
    {
        $menu = MenuItem::create(['name' => $name, 'price_satang' => 6000, 'is_available' => true]);
        if ($ingredient !== null) {
            $this->put(route('back-office.inventory.recipes.update', $menu), [
                'recipe_version' => 0, 'lines' => [['ingredient_id' => $ingredient->id, 'quantity' => $perServing]],
            ])->assertRedirect()->assertSessionHasNoErrors();
        }

        return $menu;
    }

    private function payload(array $lines): array
    {
        return [
            'request_id' => (string) Str::uuid(),
            'items' => array_map(fn (array $line) => ['menu_item_id' => $line[0]->id, 'quantity' => $line[1]], $lines),
        ];
    }

    private function changeMode(string $mode): void
    {
        $this->put(route('back-office.settings.update'), ['name' => 'ร้านทดสอบสต็อก', 'stock_shortage_mode' => $mode])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shop_settings', ['stock_shortage_mode' => $mode]);
    }

    private function receive(Ingredient $ingredient, string $quantity): void
    {
        $this->post(route('back-office.inventory.stock.store', [$ingredient, 'receipt']), [
            'quantity' => $quantity, 'request_id' => (string) Str::uuid(),
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function adjustStock(Ingredient $ingredient, string $quantity): void
    {
        $this->post(route('back-office.inventory.stock.store', [$ingredient, 'adjustment']), [
            'quantity' => $quantity, 'request_id' => (string) Str::uuid(),
            'stock_version' => $ingredient->refresh()->stock_version, 'reason' => 'ตรวจนับสต็อกจริง',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function adjustmentUrl(TableSession $round, OrderItem $item): string
    {
        return $this->post(route('back-office.payments.cancellations.preview', [$round, $item]), [
            'quantity' => 1, 'reason' => 'missing',
        ])->assertOk()->viewData('confirmationUrl');
    }

    private function advance(Order|int $order, string $status): TestResponse
    {
        return $this->patchJson(route('back-office.orders.update', $order), ['status' => $status]);
    }

    private function orderUrls(string $source, TableSession $round): array
    {
        return match ($source) {
            'qr' => [route('ordering.orders.create', $round->qr_token), route('ordering.orders.store', $round->qr_token)],
            'pos' => [route('back-office.orders.create', $round), route('back-office.orders.store', $round)],
            'pickup' => [route('takeaway.index'), route('takeaway.store')],
        };
    }
}
