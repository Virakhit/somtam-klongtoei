<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderItemCancellationReason;
use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\OrderItemCancellationService;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerMenuHighlightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_highlights_leave_the_guest_menu_and_ordering_available(): void
    {
        $round = $this->openTable('ทดสอบ');
        $url = route('ordering.orders.create', $round->qr_token);
        $this->get($url)->assertOk()->assertSee('ขณะนี้ยังไม่มีเมนูที่เปิดขาย')
            ->assertDontSee('เมนูขายดีวันนี้')->assertDontSee('โปรโมชันตอนนี้');

        $item = $this->menu('ข้าวเหนียว');
        $this->get($url)->assertOk()->assertSee($item->name)->assertDontSee('เมนูขายดีวันนี้');
        $this->postJson(route('ordering.orders.store', $round->qr_token), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('total_satang', 10000);
        $this->assertGuest();
    }

    public function test_bestsellers_use_billable_quantities_from_paid_rounds_today_and_public_catalog_names(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-22 18:00:00', 'UTC'));
        $today = $this->openTable('รอบที่ชำระวันนี้');
        $yesterday = $this->openTable('รอบที่ชำระเมื่อวาน');
        $guest = $this->openTable('โต๊ะลูกค้า');

        $leader = $this->menu('ชื่อเดิม');
        $alpha = $this->menu('A ตำไทย');
        $beta = $this->menu('B ตำปู');
        $fourth = $this->menu('อันดับสี่');
        $closed = $this->menu('ปิดขาย');
        $archived = $this->menu('เก็บออกจากร้าน');
        $cancelled = $this->menu('เฉพาะออเดอร์ยกเลิก');

        $this->order($today, $beta, 3);
        $this->order($today, $alpha, 3);
        $this->order($today, $leader, 2);
        $leader->update(['name' => 'ลาบหมู']);
        $this->order($today, $leader, 2);
        $this->order($today, $fourth, 1);
        $this->order($today, $closed, 80);
        $this->order($today, $archived, 90);
        $this->order($today, $cancelled, 99)->update(['status' => OrderStatus::Cancelled]);
        $closed->update(['is_available' => false]);
        $archived->delete();
        $this->order($yesterday, $fourth, 99);
        $this->order($guest, $fourth, 99);
        $this->confirm($yesterday, '2026-11-22 16:59:59');
        $this->confirm($today, '2026-11-22 17:00:00');

        $this->get(route('ordering.orders.create', $guest->qr_token))->assertOk()
            ->assertSee('เมนูขายดีวันนี้')
            ->assertSeeInOrder(['<li>ลาบหมู</li>', '<li>A ตำไทย</li>', '<li>B ตำปู</li>'], false)
            ->assertDontSee('<li>อันดับสี่</li>', false)->assertDontSee('<li>เฉพาะออเดอร์ยกเลิก</li>', false)
            ->assertDontSee('ชื่อเดิม')->assertDontSee('ปิดขาย')->assertDontSee('เก็บออกจากร้าน')
            ->assertDontSee($today->qr_token)->assertDontSee($yesterday->qr_token);
    }

    public function test_bestsellers_exclude_menu_items_that_were_fully_removed_from_the_bill(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-22 18:00:00', 'UTC'));
        $today = $this->openTable('รอบที่ชำระวันนี้');
        $guest = $this->openTable('โต๊ะลูกค้า');

        $removed = $this->menu('Z เมนูที่ตัดออกหมด');
        $kept = $this->menu('A เมนูที่ยังเหลือ');
        $other = $this->menu('B เมนูรอง');

        $removedOrder = $this->order($today, $removed, 2);
        $this->order($today, $kept, 1);
        $this->order($today, $other, 1);

        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $item = $removedOrder->items()->sole();
        $checkout = app(CheckoutService::class);
        $quote = $checkout->quote($today);

        app(OrderItemCancellationService::class)->cancel(
            $today->id,
            $item->id,
            2,
            OrderItemCancellationReason::Missing,
            (string) Str::uuid(),
            $quote->version(),
            10000,
            $staff,
        );
        $this->confirm($today, '2026-11-22 17:00:00');

        $this->get(route('ordering.orders.create', $guest->qr_token))->assertOk()
            ->assertSee('เมนูขายดีวันนี้')
            ->assertSee('<li>A เมนูที่ยังเหลือ</li>', false)
            ->assertSee('<li>B เมนูรอง</li>', false)
            ->assertDontSee('<li>Z เมนูที่ตัดออกหมด</li>', false);
    }

    public function test_bestsellers_feature_the_sold_item_when_two_menu_items_share_a_name(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-22 18:00:00', 'UTC'));
        $today = $this->openTable('รอบที่ชำระวันนี้');
        $guest = $this->openTable('โต๊ะลูกค้า');

        $first = $this->menu('ส้มตำไทย');
        $first->forceFill(['category' => 'หมวดแรก', 'image_path' => 'menu-images/first.webp'])->save();
        $second = $this->menu('ส้มตำไทย');
        $second->forceFill(['category' => 'หมวดที่สอง', 'image_path' => 'menu-images/second.webp'])->save();

        $this->order($today, $second, 2);
        $this->confirm($today, '2026-11-22 17:00:00');

        $this->get(route('ordering.orders.create', $guest->qr_token))->assertOk()
            ->assertSee('เมนูขายดีวันนี้')
            ->assertSee('class="so-bestsellers-photo" src="/menu-images/second.webp"', false)
            ->assertDontSee('class="so-bestsellers-photo" src="/menu-images/first.webp"', false);
    }

    public function test_bestsellers_keep_names_that_only_compare_equal_loosely(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-22 18:00:00', 'UTC'));
        $today = $this->openTable('รอบที่ชำระวันนี้');
        $guest = $this->openTable('โต๊ะลูกค้า');

        $this->order($today, $this->menu('01'), 1);
        $this->order($today, $this->menu('1'), 1);
        $this->confirm($today, '2026-11-22 17:00:00');

        $this->get(route('ordering.orders.create', $guest->qr_token))->assertOk()
            ->assertSee('เมนูขายดีวันนี้')
            ->assertSee('<li>01</li>', false)
            ->assertSee('<li>1</li>', false);
    }

    public function test_guest_notices_show_active_terms_at_start_and_disappear_at_expiry(): void
    {
        $start = CarbonImmutable::parse('2026-11-23 05:00:00', 'UTC');
        $this->travelTo($start);
        $guest = $this->openTable('โต๊ะลูกค้า');
        $url = route('ordering.orders.create', $guest->qr_token);
        $this->promotion('ลดมื้อเที่ยง', $start, $start->addHour());
        $this->promotion('ปิดใช้งาน', $start, $start->addHour(), false);
        $this->promotion('รอเริ่ม', $start->addDay(), $start->addDays(2));
        $this->promotion('หมดเขตก่อนหน้า', $start->subDay(), $start);

        $this->get($url)->assertOk()->assertSee('โปรโมชันตอนนี้')->assertSee('ลดมื้อเที่ยง')
            ->assertSee('ลด 12.50 %')->assertSee('เมื่อสั่งครบ 250.00 บาท')->assertSee('23/11/2026 13:00')
            ->assertDontSee('ปิดใช้งาน')->assertDontSee('รอเริ่ม')->assertDontSee('หมดเขตก่อนหน้า');
        $this->assertDatabaseCount('payment_checkout_promotions', 0);
        $this->travelTo($start->addHour());
        $this->get($url)->assertOk()->assertDontSee('โปรโมชันตอนนี้')->assertDontSee('ลดมื้อเที่ยง');
    }

    public function test_notices_are_scoped_to_customers_with_a_valid_table_qr(): void
    {
        $now = CarbonImmutable::now('UTC');
        $this->promotion('โปรเฉพาะหน้าลูกค้า', $now->subDay(), $now->addDay());
        $guest = $this->openTable('โต๊ะลูกค้า');
        $url = route('ordering.orders.create', $guest->qr_token);
        $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertSee('โปรเฉพาะหน้าลูกค้า');
        foreach (BackOfficeRole::cases() as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]))
                ->get($url)->assertOk()->assertDontSee('โปรเฉพาะหน้าลูกค้า');
        }

        $this->app['auth']->logout();
        $guest->forceFill(['closed_at' => $now])->save();
        $thanks = route('ordering.orders.thanks', $guest->qr_token);
        $this->get($url)->assertRedirect($thanks);
        $this->get($thanks)->assertOk()->assertDontSee('โปรเฉพาะหน้าลูกค้า')->assertDontSee('โปรโมชันตอนนี้');
        $this->get(route('ordering.orders.create', 'invalid'))->assertNotFound()->assertDontSee('โปรเฉพาะหน้าลูกค้า');
    }

    private function openTable(string $name): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => $name]));
    }

    private function menu(string $name): MenuItem
    {
        return MenuItem::create(['name' => $name, 'price_satang' => 5000]);
    }

    private function order(TableSession $round, MenuItem $item, int $quantity): Order
    {
        return app(OrderService::class)->placeFromQr($round->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $item->id, 'quantity' => $quantity]],
        ])['order'];
    }

    private function confirm(TableSession $round, string $at): void
    {
        Payment::create([
            'table_session_id' => $round->id,
            'confirmed_at' => $at,
            'confirmed_by' => User::factory()->create()->id,
            'net_satang' => Order::query()->whereBelongsTo($round)->billable()->sum('total_satang'),
        ]);
        $round->forceFill(['closed_at' => $at])->save();
    }

    private function promotion(string $name, CarbonImmutable $start, CarbonImmutable $end, bool $active = true): void
    {
        $promotion = new Promotion([
            'name' => $name, 'starts_at' => $start, 'ends_at' => $end,
            'minimum_subtotal_satang' => 25000, 'discount_type' => 'percent', 'discount_value' => 1250,
        ]);
        $promotion->is_active = $active;
        $promotion->save();
    }
}
