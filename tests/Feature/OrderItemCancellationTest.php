<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderItemCancellationReason;
use App\Enums\OrderStatus;
use App\Enums\PromotionDiscountType;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemCancellation;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\OrderItemCancellationService;
use App\Services\Reports\SalesReportPeriod;
use App\Services\Reports\SalesReportService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderItemCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_reviews_partial_qr_and_full_pos_adjustments_then_confirms_the_revised_bill(): void
    {
        $staff = User::factory()->create(['name' => 'พนักงานทดสอบ', 'back_office_role' => BackOfficeRole::Employee]);
        $round = $this->openRound('โต๊ะ A01');
        $token = $round->qr_token;
        $menu = $this->menu('ตำไทย', 6500);
        $option = $menu->options()->create(['name' => 'เพิ่มไข่เค็ม', 'type' => MenuOption::ADDON, 'price_delta_satang' => 1500, 'position' => 0]);
        $orders = app(OrderService::class);
        $qr = $orders->placeFromQr($token, $this->lines($menu, 3, [$option->id]))['order'];
        $pos = $orders->placeForStaff($round, $staff, $this->lines($this->menu('ข้าวเหนียว', 5000), 1))['order'];
        $qrItem = $qr->items()->sole();
        $posItem = $pos->items()->sole();
        $ingredient = Ingredient::create(['name' => 'มะละกอ', 'base_unit' => 'กรัม', 'low_stock_at' => 0]);
        $ingredient->forceFill(['on_hand' => 1000000])->save();
        app(InventoryService::class)->saveRecipe($menu, [['ingredient_id' => $ingredient->id, 'quantity' => 100000]], 0, $staff);
        $orders->advance($qr, OrderStatus::Accepted, $staff);
        $orders->advance($qr, OrderStatus::Preparing, $staff);
        $this->assertSame(700000, $ingredient->fresh()->on_hand);
        $movementCount = InventoryMovement::count();
        $promotion = Promotion::forceCreate([
            'name' => 'ลดเมื่อถึงยอด',
            'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
            'minimum_subtotal_satang' => 25000, 'discount_type' => PromotionDiscountType::Fixed,
            'discount_value' => 3000, 'is_active' => true,
        ]);
        $checkout = app(CheckoutService::class);
        $checkout->selectPromotion($round, $promotion->id);
        $before = $checkout->quote($round);
        $this->assertSame(26000, $before->netSatang());

        $customer = route('ordering.orders.index', $token);
        $this->get($customer)->assertOk()->assertViewHas('historyTotalSatang', 24000)->assertSee('ส่วนลด 30.00 บาท')
            ->assertDontSee('260.00 บาท')->assertDontSee('ทวนยอดหลังปรับ');
        $this->actingAs($staff)->get(route('back-office.payments.index', ['session' => $round->id, 'method' => 'cash']))
            ->assertOk()->assertSee('ปรับรายการ ตำไทย')->assertSee('ปรับรายการ ข้าวเหนียว');
        $preview = $this->post($this->previewUrl($round, $qrItem), ['quantity' => 1, 'reason' => 'incomplete', 'method' => 'cash'])
            ->assertOk()->assertSee('260.00 บาท')->assertSee('210.00 บาท')->assertSee('80.00 บาท')
            ->assertSee('ยอดหลังปรับไม่เข้าเงื่อนไขโปรโมชัน');
        $otherDevice = $this->post($this->previewUrl($round, $qrItem), ['quantity' => 1, 'reason' => 'incomplete'])
            ->assertOk()->viewData('confirmationUrl');

        $this->assertDatabaseCount('order_item_cancellations', 0);
        $this->assertSame(0, $qrItem->fresh()->cancelled_quantity);
        $url = $preview->viewData('confirmationUrl');
        $this->post($url)->assertStatus(303)->assertSessionHas('payment_status');
        $this->post($url)->assertStatus(303)->assertSessionHas('payment_status');
        $this->post($otherDevice)->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $this->assertDatabaseCount('order_item_cancellations', 1);
        $audit = OrderItemCancellation::sole();
        $this->assertSame($staff->id, (int) $audit->cancelled_by);
        $this->assertSame($staff->backOfficeDisplayName(), $audit->cancelled_by_name);
        $this->assertNotNull($audit->created_at);
        $this->assertDatabaseHas('order_items', ['id' => $qrItem->id, 'quantity' => 3, 'unit_price_satang' => 8000, 'line_total_satang' => 24000, 'cancelled_quantity' => 1]);
        $this->assertSame(700000, $ingredient->fresh()->on_hand);
        $this->assertSame($movementCount, InventoryMovement::count());
        $this->post($this->previewUrl($round, $qrItem), ['quantity' => 3, 'reason' => 'missing'])
            ->assertStatus(303)->assertSessionHasErrors('item_cancellation');

        $posUrl = $this->post($this->previewUrl($round, $posItem), ['quantity' => 1, 'reason' => 'missing', 'method' => 'cash'])
            ->assertOk()->assertSee('160.00 บาท')->viewData('confirmationUrl');
        $this->post($posUrl)->assertStatus(303)->assertSessionHas('payment_status');
        $this->assertSame(0, $posItem->fresh()->chargedQuantity());
        $this->assertSame(16000, $checkout->quote($round)->netSatang());
        $this->get($customer)->assertOk()->assertViewHas('historyTotalSatang', 16000)
            ->assertSee('2 × ตำไทย')->assertSee('฿160.00')->assertSee('ตัดออก 1 จาก 3')
            ->assertDontSee('ข้าวเหนียว')->assertDontSee('ส่วนลด 30.00 บาท')->assertDontSee('ดูยอดชำระทั้งโต๊ะ')
            ->assertDontSee('ทวนยอดหลังปรับ')->assertDontSee($staff->backOfficeDisplayName());

        $pay = route('back-office.payments.confirm', $round);
        $tender = ['payment_method' => 'cash', 'received_baht' => '200.00'];
        $this->post($pay, $tender + ['quote_version' => $before->version()])->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 0);
        $outstanding = $this->post($this->previewUrl($round, $qrItem), ['quantity' => 1, 'reason' => 'missing'])
            ->assertOk()->viewData('confirmationUrl');
        $this->post($pay, $tender + ['quote_version' => $checkout->quote($round)->version()])
            ->assertSessionHas('payment_status', fn ($status) => str_contains($status, 'เงินทอน 40.00 บาท'));
        $this->post($outstanding)->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $this->assertDatabaseCount('order_item_cancellations', 2);
        $this->assertSame(16000, Payment::sole()->net_satang);
        $this->get(route('back-office.payments.index', ['session' => $round->id]))->assertOk()
            ->assertSee('ประวัติการตัดรายการ')->assertSee($staff->backOfficeDisplayName());

        $this->get(route('ordering.receipts.show', $token))->assertOk()->assertSee('ตัดออก 1')->assertSee('฿160.00')->assertSee('฿40.00');
        $this->getJson(route('ordering.receipts.export', $token))->assertOk()
            ->assertJsonPath('items.0.quantity', 2)->assertJsonPath('items.0.cancelledQuantity', 1)->assertJsonPath('items.0.amount', '฿160.00')
            ->assertJsonPath('items.0.options.0', 'เพิ่มไข่เค็ม')
            ->assertJsonPath('items.1.quantity', 0)->assertJsonPath('items.1.amount', '฿0.00')
            ->assertJsonPath('paid', '฿160.00')->assertJsonPath('cash.1.amount', '฿40.00');
        $today = now('Asia/Bangkok')->toDateString();
        $report = app(SalesReportService::class)->read(new SalesReportPeriod($today, $today));
        $this->assertSame(16000, $report->netSatang);
        $this->assertSame([['name' => 'ตำไทย', 'quantity' => 2]], $report->menuItems);

        // The POS order was entirely removed before preparation and has no outstanding dishes.
        $this->assertNull($round->fresh()->closed_at);
        foreach (['ready', 'served'] as $status) {
            $this->patchJson(route('back-office.orders.update', $qr), ['status' => $status])->assertOk();
        }
        $this->assertNotNull($round->fresh()->closed_at);
    }

    public function test_guests_members_other_rounds_and_unsigned_requests_cannot_adjust_a_bill(): void
    {
        $round = $this->openRound('โต๊ะ A02');
        $other = $this->openRound('โต๊ะ B02');
        $orders = app(OrderService::class);
        $item = $orders->placeFromQr($round->qr_token, $this->lines($this->menu('รายการโต๊ะนี้', 1000), 1))['order']->items()->sole();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $input = ['quantity' => 1, 'reason' => 'missing'];
        $this->post($this->previewUrl($round, $item), $input)->assertRedirect(route('login'));
        $this->post($this->storeUrl($round, $item), $input)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->post($this->previewUrl($round, $item), $input)->assertForbidden();
        $this->post($this->storeUrl($round, $item), $input)->assertForbidden();
        $this->post(route('ordering.payments.show', $round->qr_token).'/items/'.$item->id.'/cancellation-requests', $input)->assertNotFound();

        $this->actingAs($staff)->post($this->previewUrl($other, $item), $input)->assertNotFound();
        $this->post($this->storeUrl($round, $item), $input)->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $valid = $this->post($this->previewUrl($round, $item), $input)->assertOk()->viewData('confirmationUrl');
        $this->post(str_replace('quantity=1', 'quantity=2', $valid))->assertStatus(303)->assertSessionHasErrors('item_cancellation');
        $orders->cancel($item->order, $staff);
        $this->post($this->previewUrl($round, $item), $input)->assertNotFound();
        $this->assertDatabaseCount('order_item_cancellations', 0);
    }

    public function test_table_payment_adjustment_endpoints_cannot_adjust_pickup_items(): void
    {
        $payload = $this->lines($this->menu('สั่งกลับบ้าน', 2500), 1);
        $id = $this->postJson(route('takeaway.store'), $payload)->assertCreated()->json('id');
        $pickup = Order::findOrFail($id);
        $round = $pickup->tableSession;
        $item = $pickup->items()->sole();
        $this->assertNull($round->table_id);

        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($staff)->post($this->previewUrl($round, $item), ['quantity' => 1, 'reason' => 'missing'])->assertNotFound();
        $signed = URL::temporarySignedRoute('back-office.payments.cancellations.store', now()->addMinutes(10), [
            'tableSession' => $round->id, 'item' => $item->id, 'quantity' => 1,
            'reason' => 'missing', 'request_id' => (string) Str::uuid(),
            'quote_version' => app(CheckoutService::class)->quote($round)->version(), 'expected_net' => 0,
        ], absolute: false);
        $this->post($signed)->assertNotFound();
        $this->assertSame(0, $item->fresh()->cancelled_quantity);
        $this->assertDatabaseCount('order_item_cancellations', 0);
    }

    public function test_removing_all_units_allows_closing_with_an_audit_and_without_payment(): void
    {
        $round = $this->openRound('โต๊ะ C03');
        $item = app(OrderService::class)->placeFromQr($round->qr_token, $this->lines($this->menu('ไม่ได้เสิร์ฟ', 5000), 2))['order']->items()->sole();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $url = $this->actingAs($staff)->post($this->previewUrl($round, $item), ['quantity' => 2, 'reason' => 'missing'])
            ->assertOk()->assertSee('0.00 บาท')->viewData('confirmationUrl');
        $this->post($url)->assertStatus(303)->assertSessionHas('payment_status');
        $quote = app(CheckoutService::class)->quote($round);
        $this->assertSame(0, $quote->netSatang());
        $this->post(route('back-office.payments.confirm', $round), ['quote_version' => $quote->version(), 'received_baht' => '0'])
            ->assertSessionHasErrors('checkout');
        $this->get(route('back-office.payments.index', ['session' => $round->id]))->assertOk()->assertSee('ปิดรอบโดยไม่รับชำระ');
        $this->post(route('back-office.payments.close-without-payment', $round), ['close_reason' => 'ตัดออกทั้งหมด'])
            ->assertSessionHas('payment_status');
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('table_session_closures', ['table_session_id' => $round->id, 'reason' => 'ตัดออกทั้งหมด']);
        $this->assertNotNull($round->fresh()->closed_at);
        $this->getJson(route('ordering.receipts.export', $round->qr_token))->assertNotFound();
    }

    public function test_item_adjustments_reduce_the_back_office_queue_and_customer_order_totals(): void
    {
        $round = $this->openRound('โต๊ะ D04');
        $menu = $this->menu('ส้มตำแซ่บ', 8000);
        $member = User::factory()->create();
        $order = app(OrderService::class)->placeFromQr($round->qr_token, $this->lines($menu, 2))['order'];
        $order->forceFill(['customer_user_id' => $member->id])->save();
        $item = $order->items()->sole();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $checkout = app(CheckoutService::class);
        $quote = $checkout->quote($round);

        app(OrderItemCancellationService::class)->cancel(
            $round->id,
            $item->id,
            1,
            OrderItemCancellationReason::Missing,
            (string) Str::uuid(),
            $quote->version(),
            8000,
            $staff,
        );

        $this->assertSame(8000, $checkout->quote($round)->netSatang());
        $this->assertSame(8000, app(OrderService::class)->subtotalSatang($round->id));

        $this->actingAs($staff)->get(route('back-office.orders.index', ['table_session_id' => $round->id]))
            ->assertOk()
            ->assertSee('฿80.00')
            ->assertSee('ตัดออก 1 จาก 2')
            ->assertDontSee('฿160.00');

        $this->actingAs($member)->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('฿80.00')
            ->assertSee('ตัดออก 1 จาก 2')
            ->assertDontSee('฿160.00');
    }

    public function test_round_subtotal_is_read_as_a_single_consistent_statement(): void
    {
        $round = $this->openRound('โต๊ะ E05');
        $menu = $this->menu('ส้มตำแซ่บ', 8000);
        $order = app(OrderService::class)->placeFromQr($round->qr_token, $this->lines($menu, 2))['order'];
        $item = $order->items()->sole();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $checkout = app(CheckoutService::class);
        $quote = $checkout->quote($round);

        app(OrderItemCancellationService::class)->cancel(
            $round->id,
            $item->id,
            1,
            OrderItemCancellationReason::Missing,
            (string) Str::uuid(),
            $quote->version(),
            8000,
            $staff,
        );

        DB::enableQueryLog();
        $subtotal = app(OrderService::class)->subtotalSatang($round->id);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(8000, $subtotal);
        $this->assertCount(1, $queries);
    }

    private function previewUrl(TableSession $round, OrderItem $item): string
    {
        return route('back-office.payments.cancellations.preview', ['tableSession' => $round->id, 'item' => $item->id]);
    }

    private function storeUrl(TableSession $round, OrderItem $item): string
    {
        return route('back-office.payments.cancellations.store', ['tableSession' => $round->id, 'item' => $item->id]);
    }

    private function openRound(string $table): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => $table]));
    }

    private function menu(string $name, int $price): MenuItem
    {
        return MenuItem::create(['name' => $name, 'price_satang' => $price, 'is_available' => true]);
    }

    private function lines(MenuItem $menu, int $quantity, array $optionIds = []): array
    {
        return ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $menu->id, 'quantity' => $quantity, 'option_ids' => $optionIds]]];
    }
}
