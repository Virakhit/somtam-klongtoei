<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PromotionDiscountType;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClosedRoundReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_receipt_and_export_use_only_historical_food_and_confirmed_payment_values(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 18:15:00', 'Asia/Bangkok'));
        $round = $this->openRound();
        $cashier = User::factory()->create(['name' => 'ชื่อผู้คิดเงิน', 'back_office_role' => BackOfficeRole::Shop]);
        $customer = User::factory()->create(['name' => 'ชื่อลูกค้า']);
        $menu = MenuItem::create(['name' => 'ตำผลไม้ที่สั่งจริง', 'price_satang' => 6500]);
        $option = $menu->options()->create(['type' => MenuOption::ADDON, 'name' => 'เพิ่มถั่วบด', 'price_delta_satang' => 1500, 'position' => 0]);
        $order = $this->place($round, $menu, 2, [$option->id]);
        $order->forceFill(['customer_user_id' => $customer->id])->save();
        app(OrderService::class)->cancel($this->place($round, MenuItem::create(['name' => 'เมนูที่ยกเลิก', 'price_satang' => 2500])), $cashier);
        $promotion = Promotion::forceCreate([
            'name' => 'โปรโมชันเดิมที่ไม่แสดง',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'minimum_subtotal_satang' => 0,
            'discount_type' => PromotionDiscountType::Fixed,
            'discount_value' => 2500,
            'is_active' => true,
        ]);
        app(CheckoutService::class)->selectPromotion($round, $promotion->id);
        $payment = $this->confirm($round, $cashier, PaymentMethod::Cash, 20000);
        $this->assertSame(13500, $payment->net_satang);
        $menu->update(['name' => 'ชื่อเมนูหลังแก้', 'price_satang' => 99900]);
        $option->update(['name' => 'ชื่อตัวเลือกหลังแก้']);
        $promotion->update(['name' => 'ชื่อโปรโมชันใหม่', 'discount_value' => 10000]);

        $token = $round->qr_token;
        $path = route('ordering.receipts.show', $token);
        $this->get(route('ordering.orders.thanks', $token))->assertOk()->assertSee($path)->assertSee('฿135.00');
        $html = $this->get($path)->assertOk()->assertSee('ใบสรุปการชำระเงิน')->assertSee($round->table->name)
            ->assertSee('ตำผลไม้ที่สั่งจริง')->assertSee('เพิ่มถั่วบด')->assertSee('฿160.00')->assertSee('−฿25.00')
            ->assertSee('฿135.00')->assertSee('เงินสด')->assertSee('฿200.00')->assertSee('฿65.00')->assertSee('เวลา 18:15')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
        $export = $this->getJson(route('ordering.receipts.export', $token))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertJsonPath('reference', $payment->id)
            ->assertJsonPath('paid', '฿135.00')->assertJsonPath('method', 'เงินสด')
            ->assertJsonPath('items', [['name' => 'ตำผลไม้ที่สั่งจริง', 'quantity' => 2, 'amount' => '฿160.00', 'options' => ['เพิ่มถั่วบด']]])
            ->assertJsonPath('totals', [['label' => 'ยอดก่อนส่วนลด', 'amount' => '฿160.00'], ['label' => 'ส่วนลด', 'amount' => '−฿25.00']])
            ->assertJsonPath('cash', [['label' => 'เงินสดที่รับ', 'amount' => '฿200.00'], ['label' => 'เงินทอน', 'amount' => '฿65.00']]);
        $this->assertSame(['shop', 'reference', 'table', 'confirmedAt', 'method', 'items', 'totals', 'paid', 'cash'], array_keys($export->json()));
        foreach ([$cashier->name, $cashier->email, $customer->name, $customer->email, 'เมนูที่ยกเลิก', 'ชื่อเมนูหลังแก้', 'ชื่อตัวเลือกหลังแก้', 'ชื่อโปรโมชันใหม่', 'โปรโมชันเดิมที่ไม่แสดง'] as $private) {
            $html->assertDontSee($private);
            $export->assertDontSee($private, false);
        }
        $export->assertDontSee($token, false)->assertDontSee($order->guest_owner_hash, false);
    }

    public function test_qr_receipt_stays_in_its_original_round_after_reopening_and_expires_at_24_hours(): void
    {
        $this->freezeTime();
        $round = $this->openRound();
        $cashier = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $this->place($round, MenuItem::create(['name' => 'รายการรอบเก่า', 'price_satang' => 6599]));
        $payment = $this->confirm($round, $cashier, PaymentMethod::Qr, 6599);

        $newRound = app(TableSessionService::class)->open($round->table);
        $this->place($newRound, MenuItem::create(['name' => 'รายการรอบใหม่', 'price_satang' => 8500]));
        $this->confirm($newRound, $cashier, PaymentMethod::Qr, 8500);

        $this->travel(1439)->minutes();
        $token = $round->qr_token;
        $receipt = route('ordering.receipts.show', $token);
        $export = route('ordering.receipts.export', $token);
        $this->get($receipt)->assertOk()->assertSee('฿65.99')->assertSee('รายการรอบเก่า')->assertDontSee('รายการรอบใหม่')->assertDontSee('เงินทอน');
        $this->getJson($export)->assertOk()->assertJsonPath('method', 'QR')->assertJsonPath('cash', [])->assertJsonPath('reference', $payment->id);
        $this->get(route('ordering.receipts.show', $newRound->qr_token))->assertOk()->assertSee('รายการรอบใหม่')->assertDontSee('รายการรอบเก่า');

        $this->travel(1)->minute();
        $this->get($receipt)->assertGone()->assertSee('หมดเวลาดูบิลแล้ว')->assertDontSee('฿65.99');
        $this->getJson($export)->assertGone()->assertJsonMissingPath('items')->assertJsonMissingPath('paid');
        $this->get(route('ordering.orders.thanks', $token))->assertOk()->assertSee('หมดเวลาดูบิลแล้ว')->assertDontSee($receipt)->assertDontSee('฿65.99');
        $this->postJson(route('ordering.orders.store', $token))->assertNotFound();
    }

    public function test_open_unknown_and_closed_unconfirmed_rounds_have_distinct_errors_without_receipt_data(): void
    {
        $round = $this->openRound();
        $token = $round->qr_token;
        $this->place($round, MenuItem::create(['name' => 'รายการก่อนชำระ', 'price_satang' => 6500]));
        $receipt = route('ordering.receipts.show', $token);
        $export = route('ordering.receipts.export', $token);

        $this->get($receipt)->assertConflict()->assertSee('รอบโต๊ะยังเปิดอยู่')->assertSee(route('ordering.orders.create', $token));
        $this->getJson($export)->assertConflict()->assertJsonMissingPath('items');
        $this->get(route('ordering.receipts.show', str_repeat('0', 64)))->assertNotFound()->assertSee('ไม่พบรอบโต๊ะ');
        $this->getJson(route('ordering.receipts.export', 'invalid'))->assertNotFound()->assertJsonMissingPath('paid');

        DB::transaction(fn () => app(TableSessionService::class)->closeAfterPayment($round->id, now()));
        $this->get($receipt)->assertNotFound()->assertSee('ยังไม่พบยอดที่ยืนยัน')->assertDontSee('รายการก่อนชำระ');
        $this->getJson($export)->assertNotFound()->assertJsonMissingPath('items')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get(route('ordering.orders.thanks', $token))->assertOk()->assertSee('ยังไม่พบยอดที่ยืนยัน')->assertDontSee($receipt);
    }

    public function test_export_has_a_size_limit_with_a_print_fallback(): void
    {
        $round = $this->openRound();
        $menu = MenuItem::create(['name' => 'รายการทดสอบขนาดบิล', 'price_satang' => 6500]);
        $order = $this->place($round, $menu);
        $snapshot = $order->items()->firstOrFail()->getAttributes();
        unset($snapshot['id']);
        foreach (array_chunk(array_fill(0, 800, $snapshot), 80) as $batch) {
            DB::table('order_items')->insert($batch);
        }
        $order->update(['total_satang' => 801 * 6500]);
        $this->confirm($round, User::factory()->create(['back_office_role' => BackOfficeRole::Shop]), PaymentMethod::Qr, 801 * 6500);

        $this->getJson(route('ordering.receipts.export', $round->qr_token))->assertStatus(413)
            ->assertJsonMissingPath('items')
            ->assertJsonPath('message', 'บิลยาวเกินขนาดภาพที่รองรับ ใช้เมนูพิมพ์ของเบราว์เซอร์เพื่อเก็บบิลทุกหน้าได้');
        $this->get(route('ordering.receipts.show', $round->qr_token))->assertOk()->assertSee($menu->name)
            ->assertViewHas('receipt', fn ($receipt) => count($receipt['items']) === 801);
    }

    private function openRound(): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะ A01']));
    }

    private function place(TableSession $round, MenuItem $menu, int $quantity = 1, array $options = []): Order
    {
        return app(OrderService::class)->placeFromQr($round->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => $quantity, 'option_ids' => $options]],
        ])['order'];
    }

    private function confirm(TableSession $round, User $cashier, PaymentMethod $method, int $received): Payment
    {
        $checkout = app(CheckoutService::class);
        Order::query()->whereBelongsTo($round)->billable()->update(['status' => OrderStatus::Served->value]);

        return $checkout->confirm($round, $cashier, $checkout->quote($round)->version(), $received, $method);
    }
}
