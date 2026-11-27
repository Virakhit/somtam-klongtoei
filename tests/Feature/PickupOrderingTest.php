<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PromotionDiscountType;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\Order;
use App\Models\Promotion;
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

    public function test_staff_reviews_pickup_adjustments_and_customer_tracking_uses_the_final_payable_amount(): void
    {
        $menu = $this->menu();
        $side = MenuItem::create(['name' => 'ข้าวเหนียว', 'price_satang' => 2500, 'is_available' => true]);
        $payload = $this->payload($menu);
        $payload['items'][0]['quantity'] = 3;
        $payload['items'][] = ['menu_item_id' => $side->id, 'quantity' => 1];
        $ticket = $this->postJson(route('takeaway.store'), $payload)->assertCreated()->json();
        $other = Order::findOrFail($this->postJson(route('takeaway.store'), $this->payload($menu))->assertCreated()->json('id'));
        $order = Order::findOrFail($ticket['id']);
        [$mainItem, $sideItem] = $order->items()->orderBy('id')->get()->all();
        $preview = route('back-office.pickups.cancellations.preview', [$order, $mainItem]);
        $sidePreview = route('back-office.pickups.cancellations.preview', [$order, $sideItem]);
        $show = route('back-office.pickups.show', $order);
        $pay = route('back-office.pickups.confirm', $order);
        $adjustment = ['quantity' => 1, 'reason' => 'incomplete'];
        $staff = User::factory()->create(['name' => 'พนักงานรับชำระ', 'back_office_role' => BackOfficeRole::Employee]);

        $this->post($preview, $adjustment)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($preview, $adjustment)->assertForbidden();
        $this->actingAs($staff)->post($preview, $adjustment)->assertRedirect($show)->assertSessionHasErrors('item_cancellation');
        $this->get($show)->assertOk()->assertDontSee('ทวนยอดหลังปรับ');
        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson(route('back-office.orders.update', $order), ['status' => $status])->assertOk();
        }

        $round = $order->tableSession;
        $promotion = Promotion::forceCreate([
            'name' => 'ส่วนลดกลับบ้าน', 'discount_type' => PromotionDiscountType::Fixed, 'discount_value' => 500,
            'minimum_subtotal_satang' => 0, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_active' => true,
        ]);
        $checkout = app(CheckoutService::class);
        $checkout->selectPromotion($round, $promotion->id);
        $oldVersion = $checkout->quote($round)->version();
        $this->get($show)->assertOk()->assertSee('ปรับรายการ ตำไทยกลับบ้าน')->assertSee('185.00 บาท');
        $this->post(route('back-office.pickups.cancellations.preview', [$order, $other->items()->sole()]), $adjustment)->assertNotFound();
        $this->post(route('back-office.pickups.cancellations.store', [$order, $mainItem]), $adjustment)
            ->assertStatus(303)->assertSessionHasErrors('item_cancellation');

        $review = $this->post($preview, $adjustment)->assertOk()->assertSee($order->pickupNumber())
            ->assertSee('185.00 บาท')->assertSee('55.00 บาท')->assertSee('130.00 บาท')->viewData('confirmationUrl');
        $staleReview = $this->post($sidePreview, $adjustment)->assertOk()->viewData('confirmationUrl');
        $this->assertDatabaseCount('order_item_cancellations', 0);
        $this->post(str_replace('quantity=1', 'quantity=2', $review))->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $this->post($review)->assertStatus(303)->assertSessionHasNoErrors();
        $this->post($review)->assertStatus(303)->assertSessionHasNoErrors();
        $this->post($staleReview)->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $this->assertDatabaseCount('order_item_cancellations', 1);
        $this->assertDatabaseHas('order_item_cancellations', [
            'table_session_id' => $round->id, 'order_item_id' => $mainItem->id, 'quantity' => 1, 'reason' => 'incomplete',
            'cancelled_by' => $staff->id, 'cancelled_by_name' => $staff->backOfficeDisplayName(), 'before_preparation' => false,
        ]);
        $this->assertSame(3, $mainItem->fresh()->quantity);
        $this->assertSame(2, $mainItem->fresh()->chargedQuantity());

        $tracking = $ticket['status_url'];
        $this->get($tracking)->assertOk()->assertViewHas('totalSatang', 13000)
            ->assertSeeText('ตำไทยกลับบ้าน × 2')->assertSeeText('ตัดออก 1 จาก 3')->assertSee('130.00 บาท')
            ->assertDontSee($staff->backOfficeDisplayName());
        $this->getJson($tracking)->assertOk()->assertJsonPath('total_satang', 13000)
            ->assertJsonPath('items.0.charged_quantity', 2)->assertJsonPath('items.0.charged_total_satang', 11000);

        $sideReview = $this->post($sidePreview, ['quantity' => 1, 'reason' => 'missing'])->assertOk()
            ->assertSee('105.00 บาท')->viewData('confirmationUrl');
        $this->post($sideReview)->assertStatus(303)->assertSessionHasNoErrors();
        $this->assertSame(0, $sideItem->fresh()->chargedQuantity());
        $this->post($pay, ['payment_method' => 'qr', 'received_baht' => '105.00', 'quote_version' => $oldVersion])
            ->assertRedirect($show)->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 0);

        $outstanding = $this->post($preview, $adjustment)->assertOk()->viewData('confirmationUrl');
        $payment = ['payment_method' => 'qr', 'quote_version' => $checkout->quote($round)->version()];
        $this->post($pay, $payment + ['received_baht' => '130.00'])->assertSessionHasErrors('received_baht');
        $this->post($pay, $payment + ['received_baht' => '105.00'])->assertRedirect($show)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $round->id, 'net_satang' => 10500, 'payment_method' => 'qr']);
        $this->getJson($tracking)->assertOk()->assertJsonPath('status', 'served')->assertJsonPath('total_satang', 10500)
            ->assertJsonPath('items.1.charged_total_satang', 0);
        $this->get($tracking)->assertOk()->assertSee('ยอดที่ชำระ')->assertSee('105.00 บาท');

        $this->post($outstanding)->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $this->post($preview, $adjustment)->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $this->assertDatabaseCount('order_item_cancellations', 2);
        $this->get($show)->assertOk()->assertSee('รับชำระและส่งมอบแล้ว')->assertSee('ประวัติการตัดรายการ')
            ->assertSee($staff->backOfficeDisplayName())->assertSee('ได้ไม่ครบ')->assertSee('55.00 บาท')->assertDontSee('ทวนยอดหลังปรับ');
    }

    public function test_pickup_can_record_handoff_when_adjustments_reduce_the_payable_amount_to_zero(): void
    {
        $ticket = $this->postJson(route('takeaway.store'), $this->payload($this->menu()))->assertCreated()->json();
        $order = Order::findOrFail($ticket['id']);
        $show = route('back-office.pickups.show', $order);
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]));
        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson(route('back-office.orders.update', $order), ['status' => $status])->assertOk();
        }

        $review = $this->post(route('back-office.pickups.cancellations.preview', [$order, $order->items()->sole()]), [
            'quantity' => 2, 'reason' => 'missing',
        ])->assertOk()->viewData('confirmationUrl');
        $this->post($review)->assertRedirect($show)->assertSessionHasNoErrors();
        $this->get($show)->assertOk()->assertSee('กรอกยอดรับ 0 บาทเพื่อบันทึกการส่งมอบ')->assertDontSee('แสดง QR');
        $this->getJson($ticket['status_url'])->assertOk()->assertJsonPath('total_satang', 0);

        $quote = app(CheckoutService::class)->quote($order->tableSession);
        $this->post(route('back-office.pickups.confirm', $order), [
            'quote_version' => $quote->version(), 'payment_method' => 'cash', 'received_baht' => '0',
        ])->assertRedirect($show)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $order->table_session_id, 'net_satang' => 0, 'payment_method' => 'cash']);
        $this->getJson($ticket['status_url'])->assertOk()->assertJsonPath('status', 'served')->assertJsonPath('total_satang', 0);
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
