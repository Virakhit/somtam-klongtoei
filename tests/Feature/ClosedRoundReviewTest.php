<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderItemCancellationReason;
use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Review;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\OrderItemCancellationService;
use App\Services\Reviews\OrderClaim;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClosedRoundReviewTest extends TestCase
{
    use RefreshDatabase;

    private TableSession $round;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        $this->round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
    }

    public function test_closed_token_redirects_reads_and_reports_closure_to_the_cart_and_history_poll(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 13:30:00', 'Asia/Bangkok'));
        $token = $this->round->qr_token;
        $store = route('ordering.orders.store', $token);
        $thanks = route('ordering.orders.thanks', $token);
        $menu = MenuItem::create(['name' => 'ส้มตำไทย', 'price_satang' => 6500]);
        $payload = $this->payload($menu);
        $this->get($thanks)->assertRedirect(route('ordering.orders.create', $token));
        $this->postJson($store, $payload)->assertCreated();
        $this->postJson($store, $payload)->assertOk()->assertJson(['replayed' => true]);
        $this->postJson($store, [...$payload, 'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]]])
            ->assertConflict()->assertHeaderMissing('X-Order-Round-Closed');

        $this->closeThroughPayment();
        $newRound = app(TableSessionService::class)->open($this->round->table);
        $this->postJson(route('ordering.orders.store', $newRound->qr_token), $this->payload($menu))->assertCreated();

        foreach (['ordering.tables.resolve', 'ordering.orders.create', 'ordering.orders.index'] as $route) {
            $this->get(route($route, $token))->assertRedirect($thanks)
                ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
            $this->get(route($route, str_repeat('0', 64)))->assertNotFound();
        }

        $closedPath = route('ordering.orders.thanks', $token, absolute: false);
        $this->get(route('ordering.orders.index', $token), ['X-Order-History-Refresh' => '1'])
            ->assertConflict()->assertHeader('X-Order-Round-Closed', $closedPath);
        $this->postJson($store, $payload)->assertNotFound()->assertHeader('X-Order-Round-Closed', $closedPath)
            ->assertJsonMissingPath('id');
        $this->post($store, $payload)->assertRedirect($thanks);
        $this->postJson(route('ordering.orders.store', str_repeat('0', 64)), $payload)
            ->assertNotFound()->assertHeaderMissing('X-Order-Round-Closed');
        $this->get(route('ordering.payments.show', $token))->assertRedirect(route('ordering.orders.thanks', $token))
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post(route('ordering.payments.promotion', $token), ['promotion_id' => null])->assertNotFound();
        $this->get(route('ordering.orders.create', $newRound->qr_token))->assertOk();
        $this->get($thanks)->assertOk()->assertSee('ขอบคุณที่ใช้บริการ')->assertSee('รีวิวได้ถึง')
            ->assertSee('เวลา 13:30')->assertSee('datetime="2026-11-26T06:30:00+00:00"', false)
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee($newRound->qr_token);
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_thanks_lists_only_its_unlinked_guest_orders_and_requires_one_verified_selection(): void
    {
        $foreign = $this->place('อาหารของเบราว์เซอร์อื่น');
        $this->withSession(['qr_order_owner_secret' => bin2hex(random_bytes(32))]);
        $mine = $this->place('อาหารที่เลือก');
        $other = $this->place('อาหารที่ยังไม่ได้เลือก');
        $this->closeThroughPayment();
        $this->travel(1439)->minutes();
        $token = $this->round->qr_token;
        $mineClaim = route('ordering.orders.claim', [$token, $mine]);
        $otherClaim = route('ordering.orders.claim', [$token, $other]);
        $this->get(route('ordering.orders.thanks', $token))->assertOk()
            ->assertSee('เลือกออเดอร์เพื่อรีวิว')->assertSee($mineClaim)->assertSee($otherClaim)
            ->assertDontSee(route('ordering.orders.claim', [$token, $foreign]));
        $this->post(route('ordering.orders.claim', [$token, $foreign]))->assertNotFound();
        $this->get($mineClaim)->assertMethodNotAllowed();
        $this->post($mineClaim)->assertRedirect(route('customer.login'));
        $member = User::factory()->create();
        $this->post(route('customer.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('customer.claim.show', $mine))->assertSessionMissing('qr_order_owner_secret');
        $this->get(route('customer.claim.show', $mine))->assertOk()->assertSee('อาหารที่เลือก')->assertDontSee('อาหารที่ยังไม่ได้เลือก');
        $this->post(route('customer.claim.confirm', $other))->assertNotFound();
        $history = route('customer.orders.index', ['round' => $this->round->id]);
        $this->post(route('customer.claim.confirm', $mine))->assertRedirect($history)->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->get($history)->assertOk()->assertSee('เขียนรีวิว')->assertDontSee('อาหารที่ยังไม่ได้เลือก');
        $this->post($otherClaim)->assertNotFound();
        $this->assertNull($other->fresh()->customer_user_id);
    }

    public function test_single_guest_order_is_the_primary_post_and_a_different_browser_gets_only_login(): void
    {
        $order = $this->place('อาหารส่วนตัว');
        $this->closeThroughPayment();
        $thanks = route('ordering.orders.thanks', $this->round->qr_token);
        $claim = route('ordering.orders.claim', [$this->round->qr_token, $order]);
        $login = route('ordering.orders.review-login', $this->round->qr_token);
        $this->get($thanks)->assertOk()->assertSee('<form method="post" action="'.$claim.'"', false)
            ->assertSee('name="_token"', false)->assertSee('เข้าสู่ระบบเพื่อดูออเดอร์ที่เก็บไว้แล้ว');

        $this->withSession(['qr_order_owner_secret' => bin2hex(random_bytes(32))])->get($thanks)->assertOk()
            ->assertSee($login)->assertDontSee($claim)->assertDontSee('อาหารส่วนตัว');
        $this->post($claim)->assertNotFound();
        $this->get($login)->assertRedirect(route('customer.login'));
        $member = User::factory()->create();
        $order->forceFill(['customer_user_id' => $member->id])->save();
        $history = route('customer.orders.index', ['round' => $this->round->id]);
        $this->post(route('customer.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect($history)->assertSessionMissing(OrderClaim::REVIEW_ROUND_SESSION);
        $this->get($history)->assertSee('อาหารส่วนตัว');
        $this->get($login)->assertRedirect($history);
        $this->actingAs(User::factory()->create())->get($history)->assertDontSee('อาหารส่วนตัว');
    }

    public function test_exact_deadline_blocks_new_claims_and_intents_that_expire_during_login(): void
    {
        $order = $this->place('อาหารที่ยังไม่ผูก');
        $this->closeThroughPayment();
        $this->travel(1439)->minutes();
        $claim = route('ordering.orders.claim', [$this->round->qr_token, $order]);
        $this->post($claim)->assertRedirect(route('customer.login'));

        $this->travel(1)->minute();
        $this->get(route('ordering.orders.thanks', $this->round->qr_token))->assertOk()
            ->assertSee('หมดเวลารีวิวแล้ว')->assertDontSee($claim);
        $this->post($claim)->assertConflict()->assertSee('หมดเวลารีวิวแล้ว');
        $member = User::factory()->create();
        $this->post(route('customer.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('customer.claim.show', $order));
        $this->get(route('customer.claim.show', $order))->assertConflict()->assertSee('หมดเวลารีวิวแล้ว')
            ->assertSee('ดูออเดอร์ของฉัน')->assertDontSee('อาหารที่ยังไม่ผูก');
        $this->post(route('customer.claim.confirm', $order))->assertConflict()->assertSee('หมดเวลารีวิวแล้ว');
        $this->delete(route('customer.claim.cancel'))->assertRedirect(route('customer.orders.index'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->assertNull($order->fresh()->customer_user_id);
    }

    public function test_review_write_expires_at_24_hours_and_previous_reviews_remain_visible(): void
    {
        $member = User::factory()->create();
        $first = $this->place('เมนูที่รีวิวแล้ว');
        $second = $this->place('เมนูที่ยังไม่รีวิว');
        foreach ([$first, $second] as $order) {
            $order->forceFill(['customer_user_id' => $member->id])->save();
        }
        $this->closeThroughPayment();
        $this->travel(1439)->minutes();
        $history = route('customer.orders.index', ['round' => $this->round->id]);
        $this->actingAs($member)->get($history)->assertOk()->assertSee('เขียนรีวิว')->assertSee('รีวิวได้ถึง');
        $this->post(route('customer.reviews.store', ['order' => $first, 'item' => $first->items()->sole(), 'round' => $this->round->id]), [
            'rating' => 5, 'comment' => 'คะแนนก่อนหมดเขต',
        ])->assertRedirect($history);

        $this->travel(1)->minute();
        $this->get($history)->assertOk()->assertSee('หมดเวลารีวิวแล้ว')->assertSee('คะแนนก่อนหมดเขต')->assertDontSee('เขียนรีวิว');
        $this->post(route('customer.reviews.store', [$second, $second->items()->sole()]), ['rating' => 4])->assertConflict();
        $this->assertDatabaseCount('reviews', 1);
        $this->get(route('ordering.reviews.index'))->assertSee('คะแนนก่อนหมดเขต');
    }

    public function test_history_login_that_crosses_deadline_explains_expiry_even_without_a_linked_order(): void
    {
        $this->place('ออเดอร์ที่ยังไม่เก็บ');
        $this->closeThroughPayment();
        $this->travel(1439)->minutes();
        $this->get(route('ordering.orders.review-login', $this->round->qr_token))->assertRedirect(route('customer.login'));

        $this->travel(1)->minute();
        $member = User::factory()->create();
        $history = route('customer.orders.index', ['round' => $this->round->id]);
        $this->post(route('customer.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect($history)->assertSessionHas('review_notice');
        $this->get($history)->assertOk()->assertSee('หมดเวลารีวิวแล้ว คุณยังดูออเดอร์ย้อนหลังได้')->assertDontSee('ออเดอร์ที่ยังไม่เก็บ');
    }

    public function test_fully_cancelled_item_cannot_be_reviewed_after_the_round_closes(): void
    {
        $member = User::factory()->create();
        $order = $this->place('เมนูที่ไม่ได้เสิร์ฟ');
        $order->forceFill(['customer_user_id' => $member->id])->save();
        $item = $order->items()->sole();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $checkout = app(CheckoutService::class);
        $quote = $checkout->quote($this->round);

        app(OrderItemCancellationService::class)->cancel(
            $this->round->id,
            $item->id,
            1,
            OrderItemCancellationReason::Missing,
            (string) Str::uuid(),
            $quote->version(),
            0,
            $staff,
        );

        app(CheckoutService::class)->closeWithoutPayment($this->round, $staff, 'ตัดออกทั้งออเดอร์');
        $history = route('customer.orders.index', ['round' => $this->round->id]);

        $this->actingAs($member)->get($history)->assertOk()
            ->assertSee('รายการนี้ถูกตัดออกจากบิล')
            ->assertDontSee('เขียนรีวิว');

        $this->post(route('customer.reviews.store', ['order' => $order, 'item' => $item]), ['rating' => 5])
            ->assertConflict();
        $this->assertDatabaseCount('reviews', 0);

        Review::forceCreate([
            'user_id' => $member->id,
            'order_item_id' => $item->id,
            'rating' => 5,
        ]);
        $this->get(route('ordering.reviews.index'))->assertOk()
            ->assertDontSee('เมนูที่ไม่ได้เสิร์ฟ')
            ->assertSee('ยังไม่มีรีวิวอาหาร');
    }

    public function test_cancelled_order_cannot_be_reviewed_and_its_legacy_review_stays_private(): void
    {
        $member = User::factory()->create();
        $cancelled = $this->place('เมนูที่ยกเลิกทั้งออเดอร์');
        $cancelled->forceFill(['customer_user_id' => $member->id])->save();
        $other = $this->place('เมนูที่ยังไม่ยกเลิก');
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        app(OrderService::class)->cancel($cancelled, $staff);
        $this->closeThroughPayment();

        $history = route('customer.orders.index', ['round' => $this->round->id]);
        $this->actingAs($member)->get($history)->assertOk()
            ->assertSee('ออเดอร์นี้ถูกยกเลิก จึงรีวิวไม่ได้')
            ->assertDontSee('เขียนรีวิว');

        $this->post(route('customer.reviews.store', ['order' => $cancelled, 'item' => $cancelled->items()->sole()]), ['rating' => 5])
            ->assertConflict();
        $this->assertDatabaseCount('reviews', 0);

        Review::forceCreate([
            'user_id' => $member->id,
            'order_item_id' => $cancelled->items()->sole()->id,
            'rating' => 5,
        ]);
        $this->get(route('ordering.reviews.index'))->assertOk()
            ->assertDontSee('เมนูที่ยกเลิกทั้งออเดอร์')
            ->assertSee('ยังไม่มีรีวิวอาหาร');
    }

    private function place(string $name): Order
    {
        $menu = MenuItem::create(['name' => $name, 'price_satang' => 6500]);
        $id = $this->postJson(route('ordering.orders.store', $this->round->qr_token), $this->payload($menu))
            ->assertCreated()->json('id');

        return Order::findOrFail($id);
    }

    private function payload(MenuItem $menu): array
    {
        return ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]]];
    }

    private function closeThroughPayment(): void
    {
        $checkout = app(CheckoutService::class);
        Order::query()->whereBelongsTo($this->round)->billable()->update(['status' => OrderStatus::Served->value]);
        $quote = $checkout->quote($this->round);
        $checkout->confirm($this->round, User::factory()->create(['back_office_role' => BackOfficeRole::Shop]), $quote->version(), $quote->netSatang());
    }
}
