<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Models\TableServiceCall;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FrontAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_share_one_call_per_open_round_and_only_staff_can_acknowledge_it(): void
    {
        $rounds = app(TableSessionService::class);
        $table = Table::create(['name' => 'โต๊ะ A1']);
        $round = $rounds->open($table);
        $other = $rounds->open(Table::create(['name' => 'โต๊ะ B2']));
        $customer = route('ordering.service-calls.store', $round->qr_token);
        $otherCustomer = route('ordering.service-calls.store', $other->qr_token);
        $menu = route('ordering.orders.create', $round->qr_token);
        $history = route('ordering.orders.index', $round->qr_token);
        $thanks = route('ordering.orders.thanks', $round->qr_token);
        $feed = route('back-office.front-alerts.index');

        $this->get($menu)->assertOk()->assertSee('เรียกพนักงาน');
        $this->get($history)->assertOk()->assertSee('เรียกพนักงาน');
        $this->get(route('takeaway.index'))->assertOk()->assertDontSee('เรียกพนักงาน');
        $this->getJson($customer)->assertOk()->assertExactJson(['state' => 'idle', 'after' => null])
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->postJson(route('ordering.service-calls.store', str_repeat('0', 64)))->assertNotFound()
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->postJson($customer, ['table_session_id' => $other->id, 'acknowledged_by' => 1])
            ->assertOk()->assertExactJson(['state' => 'pending', 'after' => null]);
        $this->flushSession();
        $this->getJson($customer)->assertJsonPath('state', 'pending');
        $this->post($customer, ['from' => 'orders'])->assertRedirect($history);
        $this->get($history)->assertOk()->assertSee('ส่งคำขอแล้ว');
        $this->assertDatabaseCount('table_service_calls', 1);
        $call = TableServiceCall::sole();
        $this->assertSame($round->id, $call->table_session_id);
        $this->assertNull($call->acknowledged_by);
        $this->postJson($otherCustomer)->assertOk();
        $otherCall = TableServiceCall::query()->where('table_session_id', $other->id)->sole();
        $ack = route('back-office.front-alerts.acknowledge', $call);

        $this->getJson($feed)->assertUnauthorized()->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson($ack)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson($feed)->assertForbidden();
        $this->postJson($ack)->assertForbidden();
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($staff)->getJson($feed)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(2, 'calls')->assertJsonPath('calls.0.table', $table->name)
            ->assertJsonMissingPath('calls.0.acknowledged_by')->assertJsonMissingPath('calls.0.table_session_id');
        $this->postJson($ack, ['acknowledged_by' => 999])->assertOk()->assertExactJson(['acknowledged' => true]);
        $acknowledged = $call->fresh();
        $this->assertSame($staff->id, $acknowledged->acknowledged_by);
        $this->assertNotNull($acknowledged->acknowledged_at);
        $this->travel(1)->minutes();
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->actingAs($admin)->postJson($ack)->assertOk();
        $this->assertSame($staff->id, $call->fresh()->acknowledged_by);
        $this->assertTrue($acknowledged->acknowledged_at->equalTo($call->fresh()->acknowledged_at));
        $this->getJson($feed)->assertJsonCount(1, 'calls')->assertJsonPath('calls.0.id', $otherCall->id);
        $this->getJson($customer)->assertExactJson(['state' => 'acknowledged', 'after' => $call->id]);
        $this->postJson($customer)->assertJsonPath('state', 'acknowledged');
        $this->assertDatabaseCount('table_service_calls', 2);
        $this->postJson($customer, ['after' => $call->id])->assertJsonPath('state', 'pending');
        $lastCall = TableServiceCall::query()->whereBelongsTo($round)->latest('id')->firstOrFail();

        DB::transaction(fn () => $rounds->closeAfterPayment($round->id, now()));
        $this->postJson(route('back-office.front-alerts.acknowledge', $lastCall))->assertExactJson(['acknowledged' => false]);
        $this->assertNull($lastCall->fresh()->acknowledged_at);
        $this->getJson($customer)->assertConflict()->assertJsonPath('return_url', route('ordering.orders.thanks', $round->qr_token, absolute: false));
        $this->postJson($customer)->assertConflict()->assertJsonPath('state', 'closed');
        $this->post($customer)->assertRedirect($thanks);
        $this->get($thanks)->assertOk()->assertDontSee('เรียกพนักงาน');
        $this->getJson($feed)->assertJsonCount(1, 'calls')->assertJsonPath('calls.0.id', $otherCall->id);
        $next = $rounds->open($table);
        $this->getJson(route('ordering.service-calls.show', $next->qr_token))->assertJsonPath('state', 'idle');
        $this->postJson(route('ordering.service-calls.store', $next->qr_token))->assertJsonPath('state', 'pending');
        $this->assertDatabaseCount('table_service_calls', 4);
    }

    public function test_staff_feed_reuses_pending_order_rules_and_links_to_each_order_source(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะ A1']));
        $menu = MenuItem::create(['name' => 'ตำไทย', 'price_satang' => 7500, 'is_available' => true]);
        $payload = fn () => [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ];
        $qr = $this->postJson(route('ordering.orders.store', $round->qr_token), $payload())->assertCreated()->json('id');
        $pickup = $this->postJson(route('takeaway.store'), $payload())->assertCreated()->json('id');
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $this->actingAs($staff)->get(route('back-office.shop'))->assertOk()->assertSee('แจ้งเตือนหน้าร้าน');
        $pos = $this->postJson(route('back-office.orders.store', $round), $payload())->assertCreated()->json('id');

        $deepLink = fn (int $id) => route('back-office.orders.index', ['table_session_id' => $round->id, 'new_order' => $id]).'#order-'.$id;
        $feed = route('back-office.front-alerts.index');
        $this->getJson($feed)->assertExactJson([
            'orders' => ['count' => 3, 'items' => [
                ['id' => $pos, 'destination' => 'โต๊ะ A1', 'source' => 'Mobile POS', 'url' => $deepLink($pos)],
                ['id' => $pickup, 'destination' => Order::findOrFail($pickup)->pickupNumber(), 'source' => 'กลับบ้าน', 'url' => route('back-office.pickups.show', $pickup)],
                ['id' => $qr, 'destination' => 'โต๊ะ A1', 'source' => 'QR', 'url' => $deepLink($qr)],
            ]],
            'calls' => [],
        ]);
        $this->getJson(route('back-office.orders.notifications'))->assertExactJson(['count' => 3, 'latest_url' => $deepLink($pos)]);
        $this->patchJson(route('back-office.orders.update', $pos), ['status' => 'accepted'])->assertOk();
        $this->getJson($feed)->assertJsonPath('orders.count', 2)->assertJsonMissing(['id' => $pos]);
        for ($index = 0; $index < 16; $index++) {
            $this->postJson(route('back-office.orders.store', $round), $payload())->assertCreated();
        }
        $this->get($deepLink($qr))->assertOk()->assertSee('id="order-'.$qr.'"', escape: false);
        $this->getJson($feed)->assertJsonPath('orders.count', 18)->assertJsonCount(10, 'orders.items');
    }

    public function test_repeated_requests_are_throttled_without_blocking_other_tables(): void
    {
        $rounds = app(TableSessionService::class);
        $round = $rounds->open(Table::create(['name' => 'โต๊ะ A1']));
        $other = $rounds->open(Table::create(['name' => 'โต๊ะ B2']));
        $call = route('ordering.service-calls.store', $round->qr_token);
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->postJson($call)->assertOk();
        }
        $this->postJson($call)->assertTooManyRequests()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->postJson(route('ordering.service-calls.store', $other->qr_token))->assertOk();
        $this->assertDatabaseCount('table_service_calls', 2);
    }
}
