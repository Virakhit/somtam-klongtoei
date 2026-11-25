<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\Order;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\Payments\CheckoutService;
use App\Services\Reports\SalesReportPeriod;
use App\Services\Reports\SalesReportService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PickupOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_takeaway_uses_catalog_snapshot_and_one_private_ticket_per_submission(): void
    {
        $menu = $this->menu();
        $spice = $menu->options()->create(['name' => 'เผ็ดน้อย', 'type' => MenuOption::SPICE, 'price_delta_satang' => 0, 'position' => 0]);
        $addon = $menu->options()->create(['name' => 'ไข่เค็ม', 'type' => MenuOption::ADDON, 'price_delta_satang' => 500, 'position' => 1]);
        $this->get(route('takeaway.index'))->assertOk()->assertSee('สั่งกลับบ้าน')->assertSee($menu->name)
            ->assertSee('รับและชำระที่ร้าน')->assertDontSee('สมัครสมาชิก');
        $payload = $this->payload($menu);
        $this->postJson(route('takeaway.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('items.0.option_ids');
        $this->assertDatabaseCount('table_sessions', 0);

        $payload['items'][0] += ['option_ids' => [$addon->id, $spice->id], 'price_satang' => 1];
        $data = $this->postJson(route('takeaway.store'), $payload)->assertCreated()->assertJsonPath('total_satang', 12000)->json();
        $order = Order::sole();
        $session = TableSession::sole();
        $this->assertSame(OrderSource::Pickup, $order->source);
        $this->assertNull($session->table_id);
        $this->assertNull($session->qr_token);
        $this->assertDatabaseCount('tables', 0);
        $menu->update(['name' => 'ชื่อใหม่', 'is_available' => false, 'price_satang' => 9999]);

        $this->get($data['status_url'])->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee($order->pickupNumber())->assertSee('ตำไทยกลับบ้าน')->assertSee('เผ็ดน้อย')->assertSee('120.00 บาท')
            ->assertDontSee('ชื่อใหม่')->assertDontSee($order->guest_owner_hash);
        $this->postJson(route('takeaway.store'), $payload)->assertOk()->assertJsonPath('id', $order->id)->assertJsonPath('replayed', true);
        $modified = $payload;
        $modified['items'][0]['quantity'] = 1;
        $this->postJson(route('takeaway.store'), $modified)->assertConflict();
        $this->postJson(route('takeaway.store'), $this->payload($menu))->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('table_sessions', 1);
        $this->assertDatabaseCount('order_items', 1);

        $this->flushSession();
        $this->get($data['status_url'])->assertNotFound();
        $this->getJson($data['status_url'])->assertNotFound();
        $this->get(route('takeaway.index'))->assertOk()->assertDontSee('ติดตามออเดอร์ล่าสุด');
        $this->postJson(route('takeaway.store'), $payload)->assertConflict()->assertJsonMissingPath('status_url');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_staff_prepares_pickup_and_atomically_records_payment_and_handoff(): void
    {
        $table = Table::create(['name' => 'โต๊ะลูกค้านั่งทาน']);
        $tableRound = app(TableSessionService::class)->open($table);
        $menu = $this->menu();
        $ingredient = Ingredient::create(['name' => 'มะละกอ', 'base_unit' => 'กรัม', 'low_stock_at' => 0]);
        $ingredient->forceFill(['on_hand' => 1000000])->save();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        app(InventoryService::class)->saveRecipe($menu, [['ingredient_id' => $ingredient->id, 'quantity' => 250000]], 0, $staff);

        $this->get(route('ordering.orders.create', $tableRound->qr_token))->assertOk()->assertSee(route('takeaway.index', absolute: false));
        $this->get(route('takeaway.index'))->assertOk();
        $payload = $this->payload($menu);
        $data = $this->postJson(route('takeaway.store'), $payload)->assertCreated()->json();
        $order = Order::findOrFail($data['id']);
        $pickupRound = $order->tableSession;
        $show = route('back-office.pickups.show', $order);
        $counter = route('back-office.pickups.index');
        $pay = route('back-office.pickups.confirm', $order);
        $report = app(SalesReportService::class);
        $today = now('Asia/Bangkok')->toDateString();
        $period = new SalesReportPeriod($today, $today);
        $validPayment = [
            'quote_version' => app(CheckoutService::class)->quote($pickupRound)->version(),
            'payment_method' => 'cash', 'received_baht' => '120.00',
        ];

        $this->get($counter)->assertRedirect(route('login'));
        $this->post($pay, $validPayment)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($show)->assertForbidden();
        $this->actingAs($staff)->get($counter)->assertOk()->assertSee($order->pickupNumber())->assertDontSee($table->name);
        $this->get(route('back-office.orders.notifications'))->assertJsonPath('latest_url', $show);
        $this->get(route('back-office.orders.index'))->assertOk()->assertSee($table->name)->assertDontSee($order->pickupNumber());
        $this->get(route('back-office.orders.create', $pickupRound))->assertNotFound();
        $this->postJson(route('back-office.orders.store', $pickupRound), $this->payload($menu))->assertNotFound();
        $this->get(route('back-office.tables.sessions.qr', $pickupRound))->assertNotFound();
        $this->get(route('back-office.payments.index'))->assertOk()->assertDontSee($order->pickupNumber());
        $this->post(route('back-office.payments.confirm', $pickupRound), $validPayment)->assertNotFound();
        $this->post($pay, $validPayment)->assertRedirect($show)->assertSessionHasErrors('checkout');
        $this->assertSame(0, $report->read($period)->netSatang);

        $this->get(route('back-office.kitchen.index'))->assertOk()->assertSeeText('กลับบ้าน '.$order->pickupNumber());
        $update = route('back-office.orders.update', $order);
        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson($update, ['status' => $status])->assertOk()->assertJsonPath('changed', true);
        }
        $this->patchJson($update, ['status' => 'ready'])->assertOk()->assertJsonPath('changed', false);
        $this->assertSame(500000, $ingredient->fresh()->on_hand);
        $this->assertSame(1, InventoryMovement::where('order_id', $order->id)->count());
        $this->getJson($data['status_url'])->assertOk()->assertJsonPath('label', 'พร้อมรับที่ร้าน');
        $this->get(route('back-office.kitchen.index'))->assertOk()->assertSee($show)->assertSee('ไปหน้ารับชำระและส่งมอบ');
        $this->patchJson($update, ['status' => 'served'])->assertConflict();

        $this->get($show)->assertOk()->assertSee('รับชำระและส่งมอบ')->assertSee('110.00 บาท');
        $this->post($pay, array_replace($validPayment, ['received_baht' => '100.00']))->assertSessionHasErrors('received_baht');
        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);
        $this->assertNull($pickupRound->fresh()->closed_at);
        $this->post($pay, $validPayment + ['confirmed_by' => 999])->assertRedirect($show)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', [
            'table_session_id' => $pickupRound->id, 'net_satang' => 11000, 'cash_received_satang' => 12000,
            'payment_method' => 'cash', 'confirmed_by' => $staff->id,
        ]);
        $this->assertSame(OrderStatus::Served, $order->fresh()->status);
        $this->assertNotNull($pickupRound->fresh()->closed_at);
        $this->assertTrue($table->activeSession()->first()->is($tableRound));
        $this->post($pay, $validPayment)->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 1);
        $this->postJson(route('takeaway.store'), $payload)->assertOk()->assertJsonPath('id', $order->id);
        $this->getJson($data['status_url'])->assertOk()->assertJsonPath('label', 'รับอาหารแล้ว');
        $this->get($show)->assertOk()->assertSee('รับชำระและส่งมอบแล้ว')->assertSee('10.00 บาท');
        $this->get($counter)->assertOk()->assertDontSee($order->pickupNumber());
        $this->get($counter.'?stage=finished')->assertOk()->assertSee($order->pickupNumber());
        $this->get(route('back-office.payments.index'))->assertOk()->assertDontSee($order->pickupNumber());

        $result = $report->read($period);
        $this->assertSame(11000, $result->netSatang);
        $this->assertSame(1, $result->confirmedSessions);
        $this->assertSame([['name' => $menu->name, 'quantity' => 2]], $result->menuItems);
    }

    private function menu(): MenuItem
    {
        return MenuItem::create(['name' => 'ตำไทยกลับบ้าน', 'price_satang' => 5500, 'is_available' => true]);
    }

    private function payload(MenuItem $menu): array
    {
        return ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]]];
    }
}
