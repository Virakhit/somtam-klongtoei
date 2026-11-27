<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Reviews\OrderClaim;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerOrderClaimTest extends TestCase
{
    use RefreshDatabase;

    private TableSession $round;

    protected function setUp(): void
    {
        parent::setUp();
        $this->round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะจำลอง']));
    }

    private function place(string $name): Order
    {
        $menu = MenuItem::create(['name' => $name, 'price_satang' => 6000, 'is_available' => true]);
        $order = app(OrderService::class)->placeFromQr($this->round->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ])['order'];
        Session::save();

        return $order;
    }

    private function select(Order $order): string
    {
        return route('ordering.orders.claim', [$this->round->qr_token, $order]);
    }

    public function test_recent_confirmation_is_matched_to_guest_history_and_only_shown_once(): void
    {
        $item = MenuItem::create(['name' => 'เมนูทดสอบ', 'price_satang' => 6500]);
        $history = route('ordering.orders.index', $this->round->qr_token);

        $response = $this->postJson(route('ordering.orders.store', $this->round->qr_token), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
        ])->assertCreated();
        $order = Order::findOrFail($response->json('id'));

        $this->get($history, ['X-Order-History-Refresh' => '1'])->assertOk()
            ->assertSee('data-order-id=""', false);
        $this->get($history)->assertOk()->assertSee('data-order-id="'.$order->id.'"', false)
            ->assertSee('ยอดอาหาร ฿130.00')
            ->assertSee(route('ordering.orders.claim', [$this->round->qr_token, $order], absolute: false));
        $this->get($history)->assertOk()->assertSee('data-order-id=""', false)
            ->assertSee('เก็บออเดอร์ไว้ดูย้อนหลัง');
        $this->assertNull($order->refresh()->customer_user_id);

        $this->withSession([
            'qr_order_owner_secret' => bin2hex(random_bytes(32)),
            'recent_qr_order' => ['round' => $this->round->id, 'id' => $order->id],
        ])->get($history)->assertOk()->assertSee('data-order-id=""', false)
            ->assertDontSee('data-order-claim', false);
        $this->post($this->select($order))->assertNotFound()->assertDontSee('เมนูทดสอบ');
    }

    public function test_only_selected_order_crosses_registration_and_requires_a_second_explicit_confirmation(): void
    {
        $first = $this->place('รายการที่เลือก');
        $other = $this->place('รายการที่ไม่ได้เลือก');
        $this->post($this->select($first))->assertRedirect(route('customer.login'));
        foreach (['customer.login', 'customer.register'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('ออเดอร์ #'.$first->id.' รอยืนยัน')
                ->assertSee('สมัครสมาชิก')
                ->assertSee('เข้าสู่ระบบ')
                ->assertSee('เก็บได้ภายใน 24 ชั่วโมงหลังปิดรอบโต๊ะ');
        }
        $guestSessionId = Session::getId();
        $this->post('/account/register', [
            'name' => 'สมาชิก', 'email' => 'new@example.test',
            'password' => 'member-password', 'password_confirmation' => 'member-password',
        ])->assertRedirect(route('customer.claim.show', $first))->assertSessionMissing('qr_order_owner_secret');
        $this->assertNotSame($guestSessionId, Session::getId());
        $member = User::sole();
        $this->assertNull($first->refresh()->customer_user_id);
        $this->get(route('customer.claim.show', $first))->assertSee($member->email)
            ->assertSee('รายการที่เลือก')->assertDontSee('รายการที่ไม่ได้เลือก');
        $this->post(route('customer.claim.confirm', $other))->assertNotFound();
        $this->post(route('customer.claim.confirm', $first), ['customer_user_id' => 999])
            ->assertRedirect(route('customer.orders.index'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->post(route('customer.claim.confirm', $first))->assertNotFound();
        $this->assertSame($member->id, (int) $first->refresh()->customer_user_id);
        $this->assertNull($other->refresh()->customer_user_id);
    }

    public function test_login_preserves_only_the_selected_intent_and_the_deadline_expires_it(): void
    {
        $member = User::factory()->create();
        $order = $this->place('อาหารก่อนเข้าสู่ระบบ');
        $this->post($this->select($order))->assertRedirect(route('customer.login'));
        $guestSessionId = Session::getId();
        $this->post('/account/login', ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('customer.claim.show', $order))->assertSessionMissing('qr_order_owner_secret');
        $this->assertNotSame($guestSessionId, Session::getId());
        $this->round->forceFill(['closed_at' => now()])->save();
        $this->travel(24)->hours();
        $this->post(route('customer.claim.confirm', $order))->assertConflict()->assertSee('หมดเวลารีวิวแล้ว');
        $this->post($this->select($order))->assertNotFound();
        $this->assertNull($order->refresh()->customer_user_id);
    }

    #[DataProvider('customerAuthFlows')]
    public function test_two_qr_orders_from_one_browser_can_be_selected_and_confirmed_after_authentication(string $entry): void
    {
        $first = $this->placeOverQr($this->round, 'จานแรกที่เลือก');
        $second = $this->placeOverQr($this->round, 'จานที่สองที่เลือก');
        $history = route('ordering.orders.index', $this->round->qr_token);
        $this->get($history)->assertOk()->assertSee('name="continue_selecting"', false);

        $this->post($this->select($first), ['continue_selecting' => '1'])->assertRedirect($history);
        $this->get($history)->assertSee('เลือกไว้ 1 ออเดอร์')->assertSee('เลือกแล้ว')->assertSee('เก็บออเดอร์ไว้ดูย้อนหลัง');
        $this->post($this->select($second), ['continue_selecting' => '1'])->assertRedirect($history);
        $this->post($this->select($second), ['continue_selecting' => '1'])->assertRedirect($history);
        $this->get($history)->assertSee('เลือกไว้ 2 ออเดอร์')->assertSee(route('customer.login'));

        $this->get(route('customer.'.$entry))->assertSee('เลือกไว้ 2 ออเดอร์');
        if ($entry === 'login') {
            $member = User::factory()->create();
            $credentials = ['email' => $member->email, 'password' => 'password'];
        } else {
            $credentials = ['name' => 'สมาชิก', 'email' => 'new@example.test',
                'password' => 'member-password', 'password_confirmation' => 'member-password'];
        }

        $this->post(route('customer.'.$entry.'.store'), $credentials)
            ->assertRedirect(route('customer.claim.show', $first))->assertSessionMissing('qr_order_owner_secret');
        $member = User::sole();
        $this->assertNull($first->fresh()->customer_user_id);
        $this->assertNull($second->fresh()->customer_user_id);
        $this->get(route('customer.claim.show', $first))->assertOk()->assertSee('จานแรกที่เลือก')->assertSee('จานที่สองที่เลือก');

        $this->post(route('customer.claim.confirm', $first))->assertRedirect(route('customer.claim.show', $second));
        $this->get(route('customer.claim.show', $second))->assertOk()->assertDontSee('จานแรกที่เลือก')->assertSee('จานที่สองที่เลือก');
        $this->post(route('customer.claim.confirm', $second))->assertRedirect(route('customer.orders.index'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->assertSame($member->id, $first->fresh()->customer_user_id);
        $this->assertSame($member->id, $second->fresh()->customer_user_id);
    }

    public static function customerAuthFlows(): array
    {
        return [['login'], ['register']];
    }

    public function test_previous_single_selection_is_carried_forward_only_with_its_browser_proof(): void
    {
        $first = $this->placeOverQr($this->round, 'รายการที่เลือกก่อนอัปเดต');
        $second = $this->placeOverQr($this->round, 'รายการที่เลือกเพิ่ม');
        $this->withSession([OrderClaim::SESSION_KEY => ['order' => $first->id, 'round' => $this->round->id, 'member' => null]]);
        $this->get(route('customer.login'))->assertSee('ออเดอร์ #'.$first->id.' รอยืนยัน');
        $this->post($this->select($second))->assertRedirect(route('customer.login'));
        $this->get(route('customer.login'))->assertSee('เลือกไว้ 2 ออเดอร์');

        $this->withSession([
            OrderClaim::SESSION_KEY => ['order' => $first->id, 'round' => $this->round->id, 'member' => null],
            'qr_order_owner_secret' => bin2hex(random_bytes(32)),
        ])->get(route('customer.login'))->assertDontSee('ออเดอร์ #'.$first->id.' รอยืนยัน');
    }

    public function test_multiple_rounds_recheck_browser_proof_and_linkage_independently_at_confirmation(): void
    {
        $member = User::factory()->create();
        $otherMember = User::factory()->create();
        $otherRound = app(TableSessionService::class)->open(Table::create(['name' => 'อีกโต๊ะ']));
        $allowed = $this->placeOverQr($this->round, 'อาหารที่เก็บได้');
        $changedOwner = $this->placeOverQr($otherRound, 'อาหารที่หลักฐานเปลี่ยน');
        $linked = $this->placeOverQr($otherRound, 'อาหารที่ผูกแล้ว');

        $this->post($this->select($changedOwner))->assertNotFound();
        $this->post($this->select($allowed))->assertRedirect(route('customer.login'));
        foreach ([$changedOwner, $linked] as $order) {
            $this->post(route('ordering.orders.claim', [$otherRound->qr_token, $order]))->assertRedirect(route('customer.login'));
        }
        $changedOwner->update(['guest_owner_hash' => str_repeat('a', 64)]);
        $linked->forceFill(['customer_user_id' => $otherMember->id])->save();
        $this->post(route('ordering.orders.claim', [$otherRound->qr_token, $linked]))->assertConflict();

        $this->post(route('customer.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('customer.claim.show', $allowed));
        $this->get(route('customer.claim.show', $allowed))->assertOk()->assertSee('อาหารที่เก็บได้')
            ->assertSee('เปิดออเดอร์นี้จากเบราว์เซอร์ปัจจุบันไม่ได้')->assertSee('ออเดอร์นี้ถูกเก็บไว้กับบัญชีแล้ว')
            ->assertDontSee('อาหารที่หลักฐานเปลี่ยน')->assertDontSee('อาหารที่ผูกแล้ว');
        $this->post(route('customer.claim.confirm', $changedOwner))->assertNotFound();
        $this->post(route('customer.claim.confirm', $linked))->assertConflict();
        $this->post(route('customer.claim.confirm', $allowed))->assertRedirect(route('customer.orders.index'))
            ->assertSessionHas('review_notice')->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->assertSame($member->id, $allowed->fresh()->customer_user_id);
        $this->assertNull($changedOwner->fresh()->customer_user_id);
        $this->assertSame($otherMember->id, $linked->fresh()->customer_user_id);
    }

    public function test_other_guest_legacy_and_pos_orders_cannot_be_selected(): void
    {
        $foreign = $this->place('ออเดอร์ลูกค้าคนแรก');
        $this->withSession(['qr_order_owner_secret' => bin2hex(random_bytes(32))]);
        $this->post($this->select($foreign))->assertNotFound();
        $legacy = $this->place('ออเดอร์เก่า');
        $legacy->update(['guest_owner_hash' => null]);
        $pos = $this->place('ออเดอร์พนักงาน');
        $pos->update(['source' => OrderSource::MobilePos]);
        $this->post($this->select($legacy))->assertNotFound();
        $this->post($this->select($pos))->assertNotFound();
        foreach ([$foreign, $legacy, $pos] as $order) {
            $this->assertNull($order->refresh()->customer_user_id);
        }
        $this->assertFalse(Session::has(OrderClaim::SESSION_KEY));
    }

    public function test_claim_cannot_be_transferred_and_an_order_item_can_be_reviewed_only_once_by_its_owner_after_closure(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($member);
        $owned = $this->place('รายการของสมาชิก');
        $unowned = $this->place('รายการอื่น');
        $this->post($this->select($owned))->assertRedirect(route('customer.claim.show', $owned));
        $this->post(route('customer.claim.confirm', $owned))->assertRedirect(route('customer.orders.index'));
        $this->post($this->select($owned))->assertConflict();
        $item = $owned->items()->sole();
        $url = route('customer.reviews.store', [$owned, $item]);
        $this->post($url, ['rating' => 5])->assertConflict();
        $this->round->forceFill(['closed_at' => now()])->save();
        $this->get(route('customer.orders.index'))->assertSee('รายการของสมาชิก')->assertDontSee('รายการอื่น');
        $this->actingAs($other)->get(route('customer.orders.index'))->assertDontSee('รายการของสมาชิก');
        $this->post($url, ['rating' => 4])->assertNotFound();
        $this->actingAs($member)->post(route('customer.reviews.store', [$owned, $unowned->items()->sole()]), ['rating' => 5])->assertNotFound();
        $this->post($url, ['rating' => 0])->assertSessionHasErrors('rating');
        $this->post($url, ['rating' => 5, 'comment' => 'รีวิวส่วนตัว', 'user_id' => $other->id, 'published_at' => now()])
            ->assertRedirect(route('customer.orders.index'));
        $this->post($url, ['rating' => 3])->assertConflict();
        $this->assertDatabaseHas('reviews', ['order_item_id' => $item->id, 'user_id' => $member->id, 'rating' => 5, 'comment' => 'รีวิวส่วนตัว']);
        $this->actingAs($other)->get(route('customer.orders.index'))->assertDontSee('รีวิวส่วนตัว');
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_ordinary_customer_login_does_not_link_guest_history(): void
    {
        $member = User::factory()->create();
        $order = $this->place('รายการก่อนล็อกอิน');
        $this->post('/account/login', ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('customer.profile'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->get(route('customer.orders.index'))->assertSee('ยังไม่มีออเดอร์')->assertDontSee('รายการก่อนล็อกอิน');
        $this->post($this->select($order))->assertNotFound();
        $this->assertNull($order->refresh()->customer_user_id);
    }

    public function test_member_claim_and_review_routes_are_unavailable_to_guests_and_all_back_office_roles(): void
    {
        $order = $this->place('รายการจำลอง');
        $item = $order->items()->sole();
        $this->get(route('customer.orders.index'))->assertRedirect(route('customer.login'));
        foreach (BackOfficeRole::cases() as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->post($this->select($order))->assertForbidden();
            $this->post(route('customer.claim.confirm', $order))->assertForbidden();
            $this->post(route('customer.reviews.store', [$order, $item]), ['rating' => 5])->assertForbidden();
        }
        $this->assertNull($order->refresh()->customer_user_id);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_guest_selection_does_not_follow_a_staff_login_logout_or_cancellation(): void
    {
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $order = $this->place('รายการรอผูก');
        $other = $this->place('อีกรายการรอผูก');
        $this->post($this->select($order));
        $this->post($this->select($other));
        $this->delete(route('customer.claim.cancel'))->assertRedirect(route('customer.login'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->post($this->select($order))->assertRedirect(route('customer.login'));
        $this->post($this->select($other))->assertRedirect(route('customer.login'));
        $this->post('/employee/login', ['email' => $employee->email, 'password' => 'password'])
            ->assertRedirect(route('back-office.employee'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->post($this->select($order))->assertForbidden();
        $this->post(route('customer.claim.confirm', $order))->assertForbidden();
        $this->get(route('customer.orders.index'))->assertForbidden();
        $this->post(route('logout'));
        $member = User::factory()->create();
        $this->actingAs($member);
        $own = $this->place('รายการที่ยกเลิกการผูก');
        $this->post($this->select($own))->assertRedirect(route('customer.claim.show', $own));
        $this->delete(route('customer.claim.cancel'))->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->post(route('customer.claim.confirm', $own))->assertNotFound();
        $this->post($this->select($own));
        $this->post('/account/logout')->assertSessionMissing(OrderClaim::SESSION_KEY);
        $this->assertNull($own->refresh()->customer_user_id);
    }

    private function placeOverQr(TableSession $round, string $name): Order
    {
        $menu = MenuItem::create(['name' => $name, 'price_satang' => 6000, 'is_available' => true]);
        $id = $this->postJson(route('ordering.orders.store', $round->qr_token), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');

        return Order::findOrFail($id);
    }
}
