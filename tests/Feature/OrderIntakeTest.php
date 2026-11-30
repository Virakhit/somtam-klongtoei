<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\Order;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_back_office_roles_can_place_and_receive_orders_but_only_shop_and_admin_can_cancel(): void
    {
        $session = $this->openRound();
        $item = $this->menuItem();
        $index = route('back-office.orders.index');
        $create = route('back-office.orders.create', $session);
        $store = route('back-office.orders.store', $session);
        $notifications = route('back-office.orders.notifications');

        $this->get($index)->assertRedirect(route('login'));
        $this->get($create)->assertRedirect(route('login'));
        $this->postJson($store, $this->payload($item))->assertUnauthorized();
        $this->getJson($notifications)->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $this->get($index)->assertForbidden();
        $this->postJson($store, $this->payload($item))->assertForbidden();
        $this->getJson($notifications)->assertForbidden();

        foreach (BackOfficeRole::cases() as $role) {
            $staff = User::factory()->create(['back_office_role' => $role]);
            $this->actingAs($staff)->get($create)->assertOk()->assertSee('Mobile POS')->assertSee($item->name);
            $id = $this->postJson($store, $this->payload($item) + ['source' => 'qr', 'status' => 'served'])
                ->assertCreated()->assertJsonPath('replayed', false)->json('id');
            $this->assertDatabaseHas('orders', [
                'id' => $id, 'source' => OrderSource::MobilePos->value, 'placed_by' => $staff->id, 'status' => OrderStatus::Pending->value,
            ]);
            $this->getJson($notifications)->assertOk()->assertJsonPath('count', 1);
            $this->get($index)->assertSee('Mobile POS')->assertSee('รับออเดอร์')->assertSee('฿74.25');
            $statusUrl = route('back-office.orders.update', $id);
            $cancelUrl = route('back-office.orders.cancel', $id);
            $this->patchJson($statusUrl, ['status' => 'ready'])->assertConflict();
            $this->patchJson($statusUrl, ['status' => 'cancelled'])->assertUnprocessable();

            foreach (['accepted', 'preparing', 'ready', 'served'] as $status) {
                $this->patch($statusUrl, ['status' => $status])->assertRedirect();
                $this->assertDatabaseHas('orders', ['id' => $id, 'status' => $status]);
            }
            $this->getJson($notifications)->assertOk()->assertExactJson(['count' => 0, 'latest_url' => null]);

            if ($role === BackOfficeRole::Employee) {
                $this->get($index)->assertDontSee('ยกเลิกออเดอร์');
                $this->patchJson($cancelUrl)->assertForbidden();
                $this->assertSame(OrderStatus::Served, Order::findOrFail($id)->status);
            } else {
                $this->get($index)->assertSee('ยกเลิกออเดอร์');
                $this->patch($cancelUrl)->assertRedirect();
                $this->assertDatabaseHas('orders', ['id' => $id, 'status' => 'cancelled', 'cancelled_by' => $staff->id]);
            }
        }

        $this->assertSame(7425, app(OrderService::class)->subtotalSatang($session->id));
    }

    public function test_qr_resolver_opens_the_menu_and_only_the_token_controls_the_round(): void
    {
        $session = $this->openRound();
        $other = $this->openRound('โต๊ะอื่น');
        $item = $this->menuItem();
        $create = route('ordering.orders.create', $session->qr_token);

        $this->get(route('ordering.tables.resolve', $session->qr_token))->assertRedirect($create);
        $this->get($create)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee($item->name)->assertDontSee($other->table->name);
        $this->postJson(route('ordering.orders.store', str_repeat('0', 64)), $this->payload($item))
            ->assertNotFound()->assertHeader('Referrer-Policy', 'no-referrer');

        $this->postJson(route('ordering.orders.store', $session->qr_token), $this->payload($item) + [
            'table_session_id' => $other->id, 'placed_by' => 999, 'source' => 'mobile_pos',
        ])->assertCreated()->assertJsonPath('total_satang', 7425);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', [
            'table_session_id' => $session->id, 'source' => OrderSource::Qr->value, 'placed_by' => null,
        ]);
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $index = route('back-office.orders.index');
        $this->actingAs($staff)->get($index.'?table_session_id='.$session->id)->assertOk()->assertSee('QR');
        $this->get($index.'?table_session_id='.$other->id)->assertSee('รอบโต๊ะนี้ยังไม่มีออเดอร์');
        $id = Order::sole()->id;
        $this->getJson(route('back-office.orders.notifications'))->assertOk()
            ->assertJsonPath('latest_url', $index.'?table_session_id='.$session->id.'&new_order='.$id.'#order-'.$id);
    }

    public function test_duplicate_delivery_preserves_server_price_and_snapshot_after_menu_updates(): void
    {
        $session = $this->openRound();
        $item = $this->menuItem();
        $spice = $item->options()->create(['name' => 'เผ็ดน้อย', 'type' => MenuOption::SPICE, 'price_delta_satang' => 0, 'position' => 0]);
        $addon = $item->options()->create(['name' => 'ข้าวโพด', 'type' => MenuOption::ADDON, 'price_delta_satang' => 1750, 'position' => 1]);
        $store = route('ordering.orders.store', $session->qr_token);
        $input = $this->payload($item);
        $input['items'][0] += ['option_ids' => [$addon->id, $spice->id], 'unit_price_satang' => 1];
        $input['items'][0]['quantity'] = 2;
        $input['total_satang'] = 2;

        $id = $this->postJson($store, $input)->assertCreated()->assertJsonPath('total_satang', 18350)->json('id');
        $item->update(['name' => 'ชื่อใหม่', 'price_satang' => 12000, 'is_available' => false]);
        $addon->update(['name' => 'ตัวเลือกใหม่', 'price_delta_satang' => 2050]);
        $input['items'][0]['option_ids'] = [$spice->id, $addon->id];
        $this->postJson($store, $input)->assertOk()->assertExactJson(['id' => $id, 'total_satang' => 18350, 'replayed' => true]);
        $input['items'][0]['quantity'] = 3;
        $this->postJson($store, $input)->assertConflict();

        $this->assertDatabaseCount('orders', 1);
        $line = Order::findOrFail($id)->items()->sole();
        $this->assertSame('ส้มตำไทย', $line->menu_item_name);
        $this->assertSame(7425, $line->base_price_satang);
        $this->assertSame(9175, $line->unit_price_satang);
        $this->assertSame(18350, $line->line_total_satang);
        $options = collect($line->options_snapshot)->keyBy('id');
        $this->assertSame('เผ็ดน้อย', $options[$spice->id]['name']);
        $this->assertSame(0, $options[$spice->id]['price_delta_satang']);
        $this->assertSame('ข้าวโพด', $options[$addon->id]['name']);
        $this->assertSame(1750, $options[$addon->id]['price_delta_satang']);
    }

    public function test_changed_prices_require_confirmation_before_creating_qr_pos_and_pickup_orders(): void
    {
        $round = $this->openRound();
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $routes = [route('ordering.orders.store', $round->qr_token), route('back-office.orders.store', $round), route('takeaway.store')];
        foreach ($routes as $index => $store) {
            $item = $this->menuItem();
            $addon = $item->options()->create(['name' => 'พิเศษ', 'type' => MenuOption::ADDON, 'price_delta_satang' => 500, 'position' => 0]);
            $input = $this->payload($item);
            $input['items'][0] += ['option_ids' => [$addon->id], 'expected_unit_price_satang' => 7925];
            $addon->update(['price_delta_satang' => 1000]);
            $this->postJson($store, $input)->assertUnprocessable()->assertJsonValidationErrors('prices')
                ->assertJsonPath('unit_prices_satang.0', 8425);
            $this->assertDatabaseCount('orders', $index);

            $input['items'][0]['expected_unit_price_satang'] = 8425;
            $id = $this->postJson($store, $input)->assertCreated()->assertJsonPath('total_satang', 8425)->json('id');
            $item->update(['price_satang' => 6000]);
            $this->postJson($store, $input)->assertOk()->assertJsonPath('replayed', true)
                ->assertJsonPath('id', $id)->assertJsonPath('total_satang', 8425);
        }
    }

    public function test_unavailable_items_and_invalid_options_reject_the_entire_submission(): void
    {
        $session = $this->openRound();
        $item = $this->menuItem();
        $offline = MenuItem::create(['name' => 'ขายหมดแล้ว', 'price_satang' => 4500, 'is_available' => false]);
        $spice = $item->options()->create(['name' => 'เผ็ดน้อย', 'type' => MenuOption::SPICE, 'price_delta_satang' => 0, 'position' => 0]);
        $outsider = $offline->options()->create(['name' => 'ไข่เค็ม', 'type' => MenuOption::ADDON, 'price_delta_satang' => 300, 'position' => 0]);
        $qr = route('ordering.orders.store', $session->qr_token);
        $this->get(route('ordering.orders.create', $session->qr_token))->assertDontSee($offline->name);

        $input = $this->payload($item);
        $this->postJson($qr, $input)->assertUnprocessable()->assertJsonValidationErrors('items.0.option_ids');
        $input['items'][0]['option_ids'] = [$spice->id, $outsider->id];
        $this->postJson($qr, $input)->assertUnprocessable()->assertJsonValidationErrors('items.0.option_ids');

        $input['items'][0]['option_ids'] = [$spice->id];
        $input['items'][] = ['menu_item_id' => $offline->id, 'quantity' => 1];
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($staff)->postJson(route('back-office.orders.store', $session), $input)
            ->assertUnprocessable()->assertJsonValidationErrors('items.1.menu_item_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_confirmed_payment_freezes_orders_but_allows_fulfilment_and_releases_the_table(): void
    {
        $session = $this->openRound();
        $item = $this->menuItem();
        $input = $this->payload($item);
        $qrUrl = route('ordering.orders.store', $session->qr_token);
        $id = $this->postJson($qrUrl, $input)->assertCreated()->json('id');
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $checkout = app(CheckoutService::class);
        $quote = $checkout->quote($session);
        $payment = $checkout->confirm($session, $admin, $quote->version(), 7425);
        $this->assertNull($session->fresh()->closed_at);
        $this->assertSame(7425, $payment->net_satang);

        $thanks = route('ordering.orders.thanks', $session->qr_token);
        $this->postJson($qrUrl, $this->payload($item))->assertConflict()->assertHeader('X-Order-Round-Closed', parse_url($thanks, PHP_URL_PATH));
        $this->postJson($qrUrl, $input)->assertConflict();
        $this->get(route('ordering.orders.create', $session->qr_token))->assertRedirect($thanks);
        $this->get($thanks)->assertOk()->assertSee('ร้านรับชำระแล้ว กำลังรอเสิร์ฟอาหารให้ครบ')
            ->assertSee(route('ordering.receipts.show', $session->qr_token))->assertDontSee('รีวิวอาหารที่สั่ง');
        $this->getJson(route('ordering.receipts.export', $session->qr_token))->assertOk()->assertJsonPath('paid', '฿74.25');
        $this->post(route('ordering.orders.promotion', $session->qr_token), ['promotion_id' => null])->assertConflict();

        $this->actingAs($admin)->postJson(route('back-office.orders.store', $session), $this->payload($item))->assertConflict();
        $this->get(route('back-office.orders.create', $session))->assertConflict();
        $this->get(route('back-office.orders.index', ['table_session_id' => $session->id]))->assertOk()
            ->assertDontSee('สั่งแทนลูกค้า')->assertDontSee('ยกเลิกออเดอร์')->assertSee('รับออเดอร์');
        $this->patchJson(route('back-office.orders.cancel', $id))->assertConflict();
        $this->getJson(route('back-office.orders.notifications'))->assertJsonPath('count', 1);
        $this->travel(4)->minutes();
        foreach (['accepted', 'preparing', 'ready', 'served'] as $status) {
            $this->patchJson(route('back-office.orders.update', $id), ['status' => $status])->assertOk()->assertJsonPath('changed', true);
        }
        $this->assertEquals(now()->startOfSecond(), $session->fresh()->closed_at);
        $this->assertTrue($session->fresh()->closed_at->greaterThan($payment->confirmed_at));
        $newRound = app(TableSessionService::class)->open($session->table);
        $this->assertNotSame($session->id, $newRound->id);
        $this->postJson($qrUrl, $this->payload($item))->assertNotFound();
        $this->get($thanks)->assertOk()->assertSee('รอบโต๊ะนี้ปิดเรียบร้อยแล้ว')->assertDontSee($newRound->qr_token);
        $this->getJson(route('back-office.orders.notifications'))->assertExactJson(['count' => 0, 'latest_url' => null]);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(7425, app(OrderService::class)->subtotalSatang($session->id));
        $this->assertSame(0, app(OrderService::class)->subtotalSatang($newRound->id));
        $this->assertSame(7425, $payment->fresh()->net_satang);
    }

    private function payload(MenuItem $item): array
    {
        return ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $item->id, 'quantity' => 1]]];
    }

    private function openRound(string $name = 'โต๊ะหนึ่ง'): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => $name]));
    }

    private function menuItem(): MenuItem
    {
        return MenuItem::create(['name' => 'ส้มตำไทย', 'price_satang' => 7425, 'is_available' => true]);
    }
}
