<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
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
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_back_office_roles_can_view_and_confirm_payments(): void
    {
        $session = $this->openTable('โต๊ะสิทธิ์');
        $index = route('back-office.payments.index');
        $confirm = route('back-office.payments.confirm', $session);

        $this->get($index)->assertRedirect(route('login'));
        $this->post($confirm)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($index)->assertForbidden();
        $this->post($confirm)->assertForbidden();

        foreach (BackOfficeRole::cases() as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]))->get($index)->assertOk();
            $this->post($confirm)->assertSessionHasErrors(['checkout', 'received_baht']);
        }

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_checkout_lists_only_billable_items_from_the_selected_round_with_their_order_status(): void
    {
        $session = $this->openTable('โต๊ะที่คิดเงิน');
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $menu = MenuItem::create(['name' => 'ตำปูปลาร้า', 'price_satang' => 6500, 'is_available' => true]);
        $spice = $menu->options()->create(['type' => MenuOption::SPICE, 'name' => 'เผ็ดน้อย', 'price_delta_satang' => 0, 'position' => 0]);
        $orders = app(OrderService::class);
        $served = $orders->placeFromQr($session->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2, 'option_ids' => [$spice->id]]],
        ])['order'];
        foreach ([OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Served] as $status) {
            $orders->advance($served, $status, $staff);
        }
        $menu->update(['name' => 'ชื่อใหม่ในเมนู']);
        $menu->forceFill(['image_path' => 'menu-images/payment-thumbnail.webp'])->save();
        $menu->delete();
        $pending = $this->order($session, 7500, 'คอหมูย่าง');
        $orders->cancel($this->order($session, 9000, 'เมนูยกเลิก'), $staff);
        $other = $this->openTable('โต๊ะอื่น');
        $this->order($other, 9900, 'เมนูโต๊ะอื่น');

        $this->actingAs($staff)->get($this->index($session))
            ->assertOk()
            ->assertSeeInOrder([
                'รายการอาหารของโต๊ะ', 'เสิร์ฟแล้ว 1 จาก 2 ออเดอร์',
                'ออเดอร์ #'.$served->id, 'เสิร์ฟแล้ว', '2 ×', 'ตำปูปลาร้า', 'เผ็ดน้อย', '130.00 บาท',
                'ออเดอร์ #'.$pending->id, 'รอรับออเดอร์', 'คอหมูย่าง', 'สรุปยอด', '205.00 บาท',
            ])
            ->assertSee('src="/menu-images/payment-thumbnail.webp"', false)
            ->assertSee('images/menu-item-placeholder.webp')
            ->assertDontSee('ชื่อใหม่ในเมนู')->assertDontSee('เมนูยกเลิก')->assertDontSee('เมนูโต๊ะอื่น');

        $this->get($this->index($other))->assertOk()->assertSee('เมนูโต๊ะอื่น')->assertDontSee('ตำปูปลาร้า');
    }

    public function test_staff_confirmation_saves_evidence_closes_the_round_and_cannot_confirm_twice(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 23)->setTime(10, 15, 0));
        $session = $this->openTable('โต๊ะหน้าครัว');
        $token = $session->qr_token;
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $this->order($session, 7555)->update(['status' => OrderStatus::Served]);
        $cancelled = $this->order($session, 9000);
        app(OrderService::class)->cancel($cancelled, $shop);
        $this->order($this->openTable('โต๊ะอื่น'), 9900);

        $page = $this->actingAs($employee)->get($this->index($session))
            ->assertOk()->assertSee('75.55 บาท')->assertDontSee('165.55 บาท')->assertDontSee('99.00 บาท');
        $input = ['payment_method' => 'qr', 'quote_version' => $page->viewData('quote')->version(), 'received_baht' => '75.55'];
        $url = route('back-office.payments.confirm', $session);
        $this->post($url, ['received_baht' => ''] + $input)->assertSessionHasErrors('received_baht');
        $this->post($url, ['received_baht' => '75.56'] + $input)->assertSessionHasErrors('received_baht');
        $this->assertNull($session->refresh()->closed_at);
        $this->assertDatabaseCount('payments', 0);

        $this->post(route('back-office.payments.confirm', $session), $input + ['confirmed_by' => $shop->id, 'net_satang' => 1])
            ->assertRedirect($this->index($session))->assertSessionHasNoErrors();

        $timestamp = now()->toDateTimeString();
        $this->assertDatabaseHas('payments', [
            'table_session_id' => $session->id,
            'net_satang' => 7555,
            'discount_satang' => 0,
            'payment_method' => 'qr',
            'cash_received_satang' => null,
            'confirmed_by' => $employee->id,
            'confirmed_at' => $timestamp,
        ]);
        $this->assertDatabaseHas('table_sessions', ['id' => $session->id, 'closed_at' => $timestamp]);
        $this->assertNull($session->table->activeSession()->first());
        $this->get(route('ordering.payments.show', $token))->assertRedirect(route('ordering.orders.thanks', $token));
        $this->get($this->index($session))->assertOk()->assertSee('23/11/2026 17:15')->assertSee($employee->name);

        $next = app(TableSessionService::class)->open($session->table);
        $this->assertNotSame($session->id, $next->id);
        $this->get(route('ordering.orders.index', $next->qr_token))->assertOk()->assertDontSee('75.55');
        $this->post(route('back-office.payments.confirm', $session), $input)->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('table_sessions', ['id' => $next->id, 'closed_at' => null]);
    }

    public function test_order_recorder_and_cashier_are_distinct_from_the_later_viewer(): void
    {
        $round = $this->openTable('โต๊ะตรวจผู้รับผิดชอบ');
        $recorder = User::factory()->create(['name' => 'สมชาย ผู้บันทึก', 'back_office_role' => BackOfficeRole::Employee]);
        $cashier = User::factory()->create(['name' => 'อรทัย ผู้คิดเงิน', 'back_office_role' => BackOfficeRole::Employee]);
        $viewer = User::factory()->create(['name' => 'ปาริชาติ ผู้ตรวจ', 'back_office_role' => BackOfficeRole::Admin]);
        $formerStaff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $menu = MenuItem::create(['name' => 'ตำปู', 'price_satang' => 6500, 'is_available' => true]);
        $input = fn () => [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ];
        $orderIndex = route('back-office.orders.index', ['table_session_id' => $round->id]);

        $this->actingAs($recorder)->post(route('back-office.orders.store', $round), $input() + ['placed_by' => $viewer->id])
            ->assertRedirect($orderIndex);
        $pos = Order::sole();
        $this->assertSame($recorder->id, $pos->placed_by);
        $qr = app(OrderService::class)->placeFromQr($round->qr_token, $input())['order'];
        $legacy = app(OrderService::class)->placeForStaff($round, $formerStaff, $input())['order'];
        $formerStaff->delete();
        $this->assertNull($legacy->refresh()->placed_by);

        $public = $this->get(route('ordering.orders.index', $round->qr_token))
            ->assertOk()->assertDontSee($recorder->name)->assertDontSee($recorder->email)
            ->assertDontSee($cashier->name)->assertDontSee('ผู้บันทึกออเดอร์');
        $this->assertTrue($public->viewData('orders')->sole()->is($qr));
        $this->assertFalse($public->viewData('orders')->sole()->relationLoaded('placedBy'));

        $this->actingAs($cashier);
        $assertOrderLabels = fn ($page) => $page->assertOk()
            ->assertSeeTextInOrder(['ออเดอร์ #'.$qr->id, 'ลูกค้าสั่งผ่าน QR'])
            ->assertSeeTextInOrder(['ออเดอร์ #'.$legacy->id, 'ไม่พบชื่อผู้บันทึก'])
            ->assertSeeTextInOrder(['ออเดอร์ #'.$pos->id, 'ผู้บันทึกออเดอร์', $recorder->name])
            ->assertDontSee($recorder->email);
        $assertOrderLabels($this->get($orderIndex));
        $page = $assertOrderLabels($this->get($this->index($round)));
        $page->assertSeeTextInOrder(['บัญชีที่จะยืนยัน', $cashier->name]);
        $quote = $page->viewData('quote');
        $this->assertTrue($quote->orders->every(fn (Order $order) => $order->relationLoaded('placedBy')));
        Order::query()->whereBelongsTo($round)->update(['status' => OrderStatus::Served->value]);

        $this->post(route('back-office.payments.confirm', $round), [
            'quote_version' => $quote->version(), 'received_baht' => '195.00', 'confirmed_by' => $viewer->id,
        ])->assertRedirect($this->index($round))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $round->id, 'confirmed_by' => $cashier->id]);
        $this->assertNotNull($round->fresh()->closed_at);

        $this->actingAs($viewer)->get($this->index($round))->assertOk()
            ->assertSeeTextInOrder(['ปิดรอบแล้ว', 'ผู้คิดเงิน', $cashier->name, 'รายการยืนยันล่าสุด', 'ผู้คิดเงิน', $cashier->name])
            ->assertDontSee('บัญชีที่จะยืนยัน')
            ->assertViewHas('shownPayment', fn (Payment $payment) => $payment->confirmer->is($cashier));
        $assertOrderLabels($this->get($orderIndex));
    }

    public function test_archived_payment_and_recorder_use_username_when_account_name_is_blank(): void
    {
        $round = $this->openTable('โต๊ะรอบเก่า');
        $staff = User::factory()->create(['name' => ' ', 'username' => 'pos-archive', 'back_office_role' => BackOfficeRole::Employee]);
        $order = $this->order($round, 6500);
        $order->forceFill(['source' => OrderSource::MobilePos, 'placed_by' => $staff->id])->save();
        $page = $this->actingAs($staff)->get($this->index($round))->assertOk()
            ->assertSeeTextInOrder(['ผู้บันทึกออเดอร์', 'pos-archive', 'บัญชีที่จะยืนยัน', 'pos-archive']);

        $this->post(route('back-office.payments.confirm', $round), [
            'quote_version' => $page->viewData('quote')->version(), 'received_baht' => '65.00',
        ])->assertSessionHasNoErrors();
        $this->travel(1)->day();
        $viewer = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        for ($index = 1; $index <= 15; $index++) {
            $laterRound = $this->openTable('โต๊ะประวัติ '.$index);
            Payment::query()->create([
                'table_session_id' => $laterRound->id, 'net_satang' => 6500, 'confirmed_by' => $viewer->id, 'confirmed_at' => now(),
            ]);
            $laterRound->forceFill(['closed_at' => now()])->save();
        }

        $this->actingAs($viewer)->get($this->index($round))->assertOk()
            ->assertSeeTextInOrder(['โต๊ะรอบเก่า', 'ผู้คิดเงิน', 'pos-archive'])
            ->assertViewHas('recentPayments', fn ($payments) => $payments->count() === 15 && ! $payments->contains('table_session_id', $round->id));
    }

    public static function cashAmounts(): array
    {
        return [['75.55', 7555, '0.00'], ['100', 10000, '24.45']];
    }

    #[DataProvider('cashAmounts')]
    public function test_employee_confirms_cash_and_gets_server_calculated_change(string $amount, int $satang, string $change): void
    {
        $round = $this->openTable('โต๊ะเงินสด');
        $this->order($round, 7555)->update(['status' => OrderStatus::Served]);
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $page = $this->actingAs($staff)->get($this->index($round).'&method=cash')
            ->assertOk()->assertSee('เงินสดที่รับ')->assertSee('data-keypad', false)->assertSee('75.55 บาท');
        $this->assertNull($round->refresh()->closed_at);
        $input = [
            'payment_method' => 'cash',
            'quote_version' => $page->viewData('quote')->version(),
            'received_baht' => $amount,
            'net_satang' => 1,
            'change_satang' => 100000,
        ];
        $url = route('back-office.payments.confirm', $round);
        $this->post($url, $input)->assertSessionHasNoErrors()
            ->assertSessionHas('payment_status', fn ($message) => str_contains($message, "เงินทอน {$change} บาท"));
        $this->assertDatabaseHas('payments', [
            'table_session_id' => $round->id, 'confirmed_by' => $staff->id,
            'net_satang' => 7555, 'payment_method' => 'cash', 'cash_received_satang' => $satang,
        ]);
        $this->assertNotNull($round->refresh()->closed_at);
        $this->post($url, $input)->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_insufficient_cash_invalid_tender_and_stale_cash_quote_leave_round_open(): void
    {
        $round = $this->openTable('โต๊ะเงินสด');
        $this->order($round, 7555);
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $quote = $this->actingAs($staff)->get($this->index($round))->viewData('quote');
        $url = route('back-office.payments.confirm', $round);
        $input = ['quote_version' => $quote->version(), 'payment_method' => 'cash', 'received_baht' => '75.54'];
        $this->post($url, $input)->assertSessionHasErrors('received_baht');
        $this->post($url, ['received_baht' => '75.555'] + $input)->assertSessionHasErrors('received_baht');
        $this->post($url, ['payment_method' => 'unknown', 'received_baht' => '75.55'] + $input)
            ->assertSessionHasErrors('payment_method');
        $this->order($round, 100);
        $this->post($url, ['received_baht' => '100'] + $input)->assertSessionHasErrors('checkout');
        $this->get($this->index($round).'&method=cash')->assertSee('76.55 บาท');
        $this->assertNull($round->refresh()->closed_at);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_stale_or_mismatched_amount_displays_current_total_without_closing_the_round(): void
    {
        $session = $this->openTable('โต๊ะเปลี่ยนยอด');
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->order($session, 10050);
        $cancelled = $this->order($session, 5000);
        $old = $this->actingAs($admin)->get($this->index($session))->assertSee('150.50 บาท')->viewData('quote');

        app(OrderService::class)->cancel($cancelled, $admin);
        $confirm = route('back-office.payments.confirm', $session);
        $redirect = $this->post($confirm, ['quote_version' => $old->version(), 'received_baht' => '100.50'])
            ->assertRedirect($this->index($session))->assertSessionHasErrors('checkout');
        $sessionCookie = $redirect->getCookie(config('session.cookie'));
        $new = $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->get($this->index($session))->assertSee('ยอดของรอบนี้เปลี่ยนแล้ว')->assertSee('100.50 บาท')->viewData('quote');

        $this->post($confirm, ['quote_version' => $new->version(), 'received_baht' => '100.49'])
            ->assertSessionHasErrors('received_baht');
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('table_sessions', ['id' => $session->id, 'closed_at' => null]);

        $this->post($confirm, ['quote_version' => $new->version(), 'received_baht' => '100.5'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $session->id, 'net_satang' => 10050]);
    }

    public function test_failure_to_close_the_table_rolls_back_payment_evidence(): void
    {
        $session = $this->openTable('โต๊ะทดสอบการย้อนกลับ');
        $this->order($session, 6000)->update(['status' => OrderStatus::Served]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $quote = $this->actingAs($shop)->get($this->index($session))->viewData('quote');

        $this->partialMock(TableSessionService::class, function ($mock) use ($session): void {
            $mock->shouldReceive('closeAfterPayment')->once()->with($session->id, \Mockery::any())
                ->andReturnUsing(function (): never {
                    $this->assertDatabaseCount('payments', 1);
                    throw ValidationException::withMessages(['checkout' => 'ปิดรอบไม่สำเร็จ']);
                });
        });

        $this->post(route('back-office.payments.confirm', $session), ['quote_version' => $quote->version(), 'received_baht' => '60'])
            ->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('table_sessions', ['id' => $session->id, 'closed_at' => null]);
    }

    public function test_empty_round_close_requires_an_authorized_staff_member_and_reason_then_releases_the_table(): void
    {
        $this->freezeTime();
        $round = $this->openTable('โต๊ะไม่มีรายการ');
        $previousToken = $round->qr_token;
        $close = route('back-office.payments.close-without-payment', $round);
        $reason = 'ลูกค้าแจ้งว่าไม่ใช้โต๊ะแล้ว';

        $this->post($close, ['close_reason' => $reason])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($close, ['close_reason' => $reason])->assertForbidden();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($staff)->get($this->index($round))->assertOk()->assertSee($close)
            ->assertSee('ปิดรอบโดยไม่รับชำระ');
        $this->post($close, ['close_reason' => '  '])->assertSessionHasErrors('close_reason');
        $this->assertNull($round->fresh()->closed_at);

        $this->post($close, ['close_reason' => $reason, 'closed_by' => 0])
            ->assertRedirect($this->index($round))->assertSessionHasNoErrors();
        $this->assertEquals(now()->startOfSecond(), $round->refresh()->closed_at);
        $this->assertNull($round->table->activeSession()->first());
        $this->assertDatabaseHas('table_session_closures', [
            'table_session_id' => $round->id, 'closed_by' => $staff->id, 'reason' => $reason,
        ]);
        $this->post($close, ['close_reason' => 'เปลี่ยนเหตุผลย้อนหลัง'])->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('table_session_closures', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->get($this->index($round))->assertOk()->assertSee($staff->name)->assertSee($reason);
        $this->get(route('back-office.tables.history', $round->table))->assertOk()->assertSee($this->index($round));
        $this->get(route('ordering.orders.thanks', $previousToken))->assertOk()->assertSee('รอบนี้ปิดโดยไม่รับชำระ')
            ->assertDontSee($reason)->assertDontSee(route('ordering.receipts.show', $previousToken));
        $this->get(route('ordering.receipts.show', $previousToken))->assertNotFound();

        $this->post(route('back-office.tables.sessions.store', $round->table))->assertRedirect();
        $new = $round->table->activeSession()->sole();
        $this->assertNotSame($round->id, $new->id);
        $this->assertNotSame($previousToken, $new->qr_token);
        $menu = MenuItem::create(['name' => 'ส้มตำ', 'price_satang' => 5000, 'is_available' => true]);
        $input = ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]]];
        $this->postJson(route('ordering.orders.store', $previousToken), $input)->assertNotFound();
        $this->postJson(route('ordering.orders.store', $new->qr_token), $input)->assertCreated();
        $this->assertDatabaseHas('orders', ['table_session_id' => $new->id]);
    }

    public function test_only_fully_cancelled_orders_qualify_for_unpaid_close_even_when_the_current_balance_is_zero(): void
    {
        $round = $this->openTable('โต๊ะออเดอร์ฟรี');
        $discountedRound = $this->openTable('โต๊ะลดเต็มยอด');
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->actingAs($staff)->get($this->index($round))->assertSee('ปิดรอบโดยไม่รับชำระ');
        $free = $this->order($round, 0);
        $this->order($discountedRound, 10000);
        $promotion = $this->promotion('ลดเต็มยอด');
        $promotion->update(['discount_value' => 10000]);
        $this->post(route('ordering.orders.promotion', $discountedRound->qr_token), ['promotion_id' => $promotion->id])
            ->assertSessionHasNoErrors();

        foreach ([$round, $discountedRound] as $session) {
            $page = $this->get($this->index($session))->assertOk()->assertDontSee('ปิดรอบโดยไม่รับชำระ');
            $this->assertSame(0, $page->viewData('quote')->netSatang());
            $this->post(route('back-office.payments.close-without-payment', $session), ['close_reason' => 'ลองใช้แบบฟอร์มเดิม'])
                ->assertSessionHasErrors('checkout');
            $this->assertNull($session->fresh()->closed_at);
        }
        $this->patch(route('back-office.orders.cancel', $free))->assertRedirect();
        $this->get($this->index($round))->assertSee('ปิดรอบโดยไม่รับชำระ');
        $this->post(route('back-office.payments.close-without-payment', $round), ['close_reason' => 'ยกเลิกครบ'])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($round->fresh()->closed_at);
        $this->assertDatabaseCount('payments', 0);

        $quote = $this->get($this->index($discountedRound))->viewData('quote');
        $this->post(route('back-office.payments.confirm', $discountedRound), ['quote_version' => $quote->version(), 'received_baht' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $discountedRound->id, 'net_satang' => 0, 'discount_satang' => 10000]);
        $this->assertNull($discountedRound->fresh()->closed_at);
        $this->post(route('back-office.payments.close-without-payment', $discountedRound), ['close_reason' => 'รับชำระแล้ว'])
            ->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('table_session_closures', 1);
    }

    public function test_legacy_payment_redirects_to_the_original_round_history_without_leaking_checkout_data(): void
    {
        config(['payments.qr_image_path' => null]);
        $session = $this->openTable('โต๊ะหน้าร้าน');
        $other = $this->openTable('โต๊ะริมหน้าต่าง');
        $this->order($session, 7900, 'ส้มตำไทย');
        $this->order($other, 13800, 'ต้มแซ่บ');

        $this->get(route('ordering.payments.show', ['token' => $session->qr_token, 'session' => $other->id]))
            ->assertRedirect(route('ordering.orders.index', $session->qr_token))->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('ordering.orders.index', $session->qr_token))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('โต๊ะหน้าร้าน')->assertSee('1 × ส้มตำไทย')->assertSee('฿79.00')
            ->assertDontSee('ต้มแซ่บ')->assertDontSee('ดูยอดชำระทั้งโต๊ะ')->assertDontSee('บันทึกภาพ QR')
            ->assertDontSee('โต๊ะริมหน้าต่าง')->assertDontSee('138.00 บาท')->assertDontSee($other->qr_token);
        $this->get(route('ordering.payments.show', (string) $other->id))->assertNotFound()
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('ordering.payments.promotion', str_repeat('a', 64)), ['promotion_id' => null])->assertNotFound();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_configured_static_qr_is_rendered_as_a_local_image(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'payment-image-'.Str::uuid();
        mkdir($directory);
        $image = $directory.DIRECTORY_SEPARATOR.'checkout.png';

        try {
            file_put_contents($image, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg=='));
            $this->app->usePublicPath($directory);
            config(['payments.qr_image_path' => 'checkout.png']);

            $session = $this->openTable('โต๊ะ QR');
            $this->order($session, 12500);
            $this->get(route('ordering.orders.index', $session->qr_token))
                ->assertOk()->assertDontSee('src="/checkout.png"', false)->assertDontSee('125.00 บาทในแอปธนาคาร')
                ->assertDontSee('name="received_baht"', false)->assertDontSee('data-keypad', false);

            foreach (BackOfficeRole::cases() as $role) {
                $staff = User::factory()->create(['back_office_role' => $role]);
                $this->actingAs($staff)->get($this->index($session))->assertOk()
                    ->assertSee('125.00 บาท')->assertSee('src="/checkout.png"', false)->assertSee('ยอดโอนที่ตรวจแล้ว');
            }
            $this->assertDatabaseCount('payments', 0);
            $this->assertNull($session->refresh()->closed_at);
        } finally {
            if (is_file($image)) {
                unlink($image);
            }
            rmdir($directory);
        }
    }

    public function test_customer_promotion_changes_only_its_round_and_the_discount_is_confirmed(): void
    {
        $session = $this->openTable('โต๊ะมีโปร');
        $other = $this->openTable('โต๊ะไม่มีโปร');
        $this->order($session, 15000);
        $this->order($other, 10000);
        $promotion = $this->promotion('ลดสิบบาท');
        $customerUrl = route('ordering.orders.index', $session->qr_token);

        $this->post(route('ordering.payments.promotion', $session->qr_token), ['promotion_id' => $promotion->id, 'table_session_id' => $other->id])
            ->assertRedirect($customerUrl)->assertStatus(303);
        $this->get($customerUrl)->assertOk()->assertSee('ส่วนลด 10.00 บาท')->assertDontSee('140.00 บาท');
        $this->get(route('ordering.orders.index', $other->qr_token))->assertOk()->assertSee('฿100.00')->assertDontSee('ส่วนลด 10.00 บาท');
        $this->assertDatabaseCount('payments', 0);

        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $quote = $this->actingAs($staff)->get($this->index($session))->assertSee('140.00 บาท')->viewData('quote');
        $this->post(route('back-office.payments.confirm', $session), ['quote_version' => $quote->version(), 'received_baht' => '140.00'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $session->id, 'net_satang' => 14000, 'discount_satang' => 1000]);
        $this->assertDatabaseMissing('payment_checkout_promotions', ['table_session_id' => $other->id]);
    }

    public function test_promotion_expiry_requires_staff_to_review_the_new_total(): void
    {
        $session = $this->openTable('โต๊ะโปรหมดอายุ');
        $this->order($session, 15000);
        $promotion = $this->promotion('ลดเฉพาะช่วงนี้');
        $this->post(route('ordering.orders.promotion', $session->qr_token), ['promotion_id' => $promotion->id])->assertSessionHasNoErrors();

        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $quote = $this->actingAs($shop)->get($this->index($session))->assertSee('140.00 บาท')->viewData('quote');

        $this->travel(2)->hours();
        $this->post(route('back-office.payments.confirm', $session), ['quote_version' => $quote->version(), 'received_baht' => '140'])
            ->assertSessionHasErrors('checkout');
        $this->get($this->index($session))->assertOk()->assertSee('150.00 บาท')->assertDontSee('140.00 บาท');
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('table_sessions', ['id' => $session->id, 'closed_at' => null]);
    }

    private function index(TableSession $session): string
    {
        return route('back-office.payments.index', ['session' => $session->id]);
    }

    private function openTable(string $name): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => $name]));
    }

    private function order(TableSession $session, int $satang, string $name = 'ส้มตำไทย'): Order
    {
        $menu = MenuItem::create(['name' => $name, 'price_satang' => $satang, 'is_available' => true]);

        return app(OrderService::class)->placeFromQr($session->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ])['order'];
    }

    private function promotion(string $name): Promotion
    {
        $promotion = new Promotion([
            'name' => $name,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'minimum_subtotal_satang' => 10000,
            'discount_type' => PromotionDiscountType::Fixed,
            'discount_value' => 1000,
        ]);
        $promotion->is_active = true;
        $promotion->save();

        return $promotion;
    }
}
