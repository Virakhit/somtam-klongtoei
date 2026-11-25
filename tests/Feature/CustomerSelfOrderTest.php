<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use App\Services\OrderService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerSelfOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_uses_shop_categories_and_keeps_older_uncategorized_items_available(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
        MenuItem::create(['name' => 'ตำไทย', 'category' => 'ส้มตำ', 'price_satang' => 6500]);
        MenuItem::create(['name' => 'ชาเย็น', 'price_satang' => 3500]);
        MenuItem::create(['name' => 'ขายหมดชั่วคราว', 'category' => 'เมนูที่ซ่อน', 'price_satang' => 6500, 'is_available' => false]);
        $placeholder = asset('images/menu-item-placeholder.webp');

        $this->get(route('ordering.orders.create', $round->qr_token))
            ->assertOk()
            ->assertSee('เลือกหมวดอาหาร')
            ->assertSee('ส้มตำ')
            ->assertSee('อื่น ๆ')
            ->assertSee('ตำไทย')
            ->assertSee('ชาเย็น')
            ->assertSee('src="'.$placeholder.'" alt="" loading="lazy"', false)
            ->assertSee('class="so-detail-photo" src="'.$placeholder.'"', false)
            ->assertDontSee('ขายหมดชั่วคราว')
            ->assertDontSee('เมนูที่ซ่อน')
            ->assertSee(route('takeaway.index', absolute: false))
            ->assertDontSee(route('ordering.payments.show', $round->qr_token, absolute: false))
            ->assertDontSee('data-payment-link', false);
    }

    public function test_two_guest_sessions_at_one_table_only_see_and_replay_their_own_orders(): void
    {
        $sessions = app(TableSessionService::class);
        $round = $sessions->open(Table::create(['name' => 'โต๊ะหนึ่ง']));
        $other = $sessions->open(Table::create(['name' => 'โต๊ะอื่น']));
        $menu = route('ordering.orders.create', $round->qr_token);
        $url = route('ordering.orders.index', $round->qr_token);
        $store = route('ordering.orders.store', $round->qr_token);
        $cookie = config('session.cookie');
        $guestA = $this->get($menu)->assertOk()->getCookie($cookie)->getValue();
        $this->app['session']->flush();
        $guestB = $this->get($menu)->assertOk()->getCookie($cookie)->getValue();
        $this->assertNotSame($guestA, $guestB);

        $grilled = MenuItem::create(['name' => 'คอหมูย่าง', 'price_satang' => 9500]);
        $fish = MenuItem::create(['name' => 'ปลาทอด', 'price_satang' => 12500]);
        $salad = MenuItem::create(['name' => 'ตำไทย', 'price_satang' => 5000]);
        $rice = MenuItem::create(['name' => 'ข้าวเหนียว', 'price_satang' => 1500]);
        $payloadA = $this->payload($grilled, 2);
        $payloadB = $this->payload($fish);
        $this->useGuestSession($guestA);
        $idA = $this->postJson($store, $payloadA)->assertCreated()->json('id');
        $this->postJson(route('ordering.orders.store', $other->qr_token), $this->payload($salad))->assertCreated();

        $this->useGuestSession($guestB);
        $this->get($url.'?order_id='.$idA)->assertOk()->assertDontSee($grilled->name);
        $this->postJson($store, $payloadA)->assertConflict()->assertJsonMissingPath('total_satang');
        $idB = $this->postJson($store, $payloadB)->assertCreated()->json('id');
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $orders = app(OrderService::class);
        $orders->placeForStaff($round, $staff, $this->payload($rice));
        // Existing orders with no guest proof still contribute to the bill.
        $legacyPayload = $this->payload($salad);
        $legacy = $orders->placeFromQr($round->qr_token, $legacyPayload)['order'];
        $legacy->update(['guest_owner_hash' => null]);
        $this->postJson($store, $legacyPayload)->assertConflict()->assertJsonMissingPath('id');
        $this->get($url)->assertOk()->assertSee('ออเดอร์ #'.$idB.'<', false)
            ->assertViewHas('historyTotalSatang', 12500)
            ->assertSee($fish->name)->assertDontSee($grilled->name)->assertDontSee($rice->name)->assertDontSee($salad->name);

        $orderA = Order::findOrFail($idA);
        $orderA->update(['status' => OrderStatus::Ready]);
        $grilled->update(['name' => 'ชื่อที่เพิ่งเปลี่ยน']);
        $this->useGuestSession($guestA);
        $this->postJson($store, $payloadA)->assertOk()->assertExactJson(['id' => $idA, 'total_satang' => 19000, 'replayed' => true]);
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertViewHas('historyTotalSatang', 19000)
            ->assertSee('พร้อมเสิร์ฟ')->assertSee('2 × คอหมูย่าง')->assertSee('190.00')
            ->assertDontSee('ชื่อที่เพิ่งเปลี่ยน')->assertDontSee($fish->name)->assertDontSee($salad->name)
            ->assertDontSee($rice->name)->assertDontSee($payloadA['request_id'])->assertDontSee($orderA->guest_owner_hash);
        $this->get(route('ordering.payments.show', $round->qr_token))->assertRedirect($url);
        $this->get($url)->assertOk()->assertDontSee('380.00')->assertDontSee('ดูยอดชำระทั้งโต๊ะ')
            ->assertDontSee(route('ordering.payments.show', $round->qr_token, absolute: false));
        $this->assertSame(38000, $orders->subtotalSatang($round->id));

        $this->app['session']->invalidate();
        $this->get($url)->assertOk()->assertDontSee('คอหมูย่าง')->assertDontSee($fish->name)->assertDontSee($salad->name);
        $round->forceFill(['closed_at' => now()])->save();
        $this->useGuestSession($guestB);
        $this->get($url)->assertRedirect(route('ordering.orders.thanks', $round->qr_token))->assertDontSee($fish->name);
        $this->postJson($store, $payloadB)->assertNotFound();
        $newRound = $sessions->open($round->table);
        $this->get(route('ordering.orders.index', $newRound->qr_token))->assertOk()->assertDontSee($fish->name);
        $this->actingAs($staff)->get(route('back-office.orders.index', ['table_session_id' => $round->id]))
            ->assertOk()->assertSee('คอหมูย่าง')->assertSee($fish->name)->assertSee($rice->name)->assertSee($salad->name);
    }

    public function test_guest_can_discover_membership_and_return_to_the_same_qr_menu_after_registering(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
        $menu = route('ordering.orders.create', $round->qr_token);
        $register = route('ordering.orders.membership', [$round->qr_token, 'register'], absolute: false);
        $login = route('ordering.orders.membership', [$round->qr_token, 'login'], absolute: false);
        $rice = MenuItem::create(['name' => 'ข้าวเหนียว', 'price_satang' => 1500]);

        $this->get(route('ordering.tables.resolve', $round->qr_token))->assertRedirect($menu);
        $this->get($menu)->assertOk()->assertSee('สั่งอาหารได้เลย สมัครสมาชิกตามสะดวก')
            ->assertSee('href="'.$register.'"', false)->assertSee('href="'.$login.'"', false)
            ->assertSee($rice->name);
        $this->get($login)->assertRedirect(route('customer.login'));
        $this->get(route('customer.login'))->assertSee('กลับไปสั่งอาหาร');
        $this->get($menu)->assertSessionMissing('customer_qr_menu');
        $this->get($register)->assertRedirect(route('customer.register'));
        $this->get(route('customer.register'))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('กลับไปสั่งอาหาร')->assertSee(route('ordering.orders.create', $round->qr_token, absolute: false));

        $this->post(route('customer.register.store'), [
            'name' => 'ลูกค้าทดสอบ',
            'email' => 'qr-member@example.test',
            'password' => 'customer-password',
            'password_confirmation' => 'customer-password',
        ])->assertRedirect($menu)->assertSessionMissing('customer_qr_menu');
        $this->get($menu)->assertOk()->assertSee('ประวัติออเดอร์สมาชิก')
            ->assertSee('data-previous-draft-scope')->assertDontSee($register);
        $this->postJson(route('ordering.orders.store', $round->qr_token), $this->payload($rice))->assertCreated();
    }

    public function test_membership_entry_after_ordering_guides_the_guest_to_select_the_order_first(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
        $login = route('ordering.orders.membership', [$round->qr_token, 'login']);
        $history = route('ordering.orders.index', $round->qr_token);
        $rice = MenuItem::create(['name' => 'ข้าวเหนียว', 'price_satang' => 1500]);

        $orderId = $this->postJson(route('ordering.orders.store', $round->qr_token), $this->payload($rice))
            ->assertCreated()->json('id');
        $this->get($login)->assertRedirect($history);
        $this->get($history)->assertOk()->assertSee('ที่รายการที่ต้องการเก็บ จากนั้นสมัครสมาชิกหรือเข้าสู่ระบบ')
            ->assertSee($rice->name);
        $this->post(route('ordering.orders.claim', [$round->qr_token, $orderId]))
            ->assertRedirect(route('customer.login'));
        $this->get(route('customer.login'))->assertSee(route('customer.register'));
    }

    public function test_history_total_includes_older_orders_and_excludes_cancelled_orders(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
        $history = route('ordering.orders.index', $round->qr_token);
        $orders = app(OrderService::class);
        $rice = MenuItem::create(['name' => 'ข้าวเหนียว', 'price_satang' => 1500]);
        $olderItem = MenuItem::create(['name' => 'จิ้มจุ่มหมู', 'price_satang' => 24850]);
        $cancelledItem = MenuItem::create(['name' => 'ลาบหมู', 'price_satang' => 8900]);

        $this->get($history)->assertOk()
            ->assertSee('ยอดรวมออเดอร์ของคุณ')->assertSee('฿0.00')
            ->assertSee('คุณยังไม่มีออเดอร์ในรอบนี้');

        $orders->placeFromQr($round->qr_token, $this->payload($olderItem));
        for ($i = 0; $i < 31; $i++) {
            $orders->placeFromQr($round->qr_token, $this->payload($rice));
        }
        $cancelled = $orders->placeFromQr($round->qr_token, $this->payload($cancelledItem))['order'];
        $cancelled->update(['status' => OrderStatus::Cancelled]);

        $this->get($history)->assertOk()
            ->assertSee('฿713.50')
            ->assertSee('แสดง 30 ออเดอร์ล่าสุดของคุณ')
            ->assertSee($cancelledItem->name)->assertSee('ยกเลิกแล้ว')
            ->assertDontSee($olderItem->name);
    }

    private function useGuestSession(string $sessionId): void
    {
        // Clear the test application's in-memory attributes before loading the browser's cookie.
        $this->app['session']->flush();
        $this->withCookie(config('session.cookie'), $sessionId)->withCredentials();
    }

    private function payload(MenuItem $item, int $quantity = 1): array
    {
        return ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $item->id, 'quantity' => $quantity]]];
    }
}
