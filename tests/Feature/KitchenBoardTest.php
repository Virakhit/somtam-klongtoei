<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class KitchenBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_navigation_and_snapshot_follow_back_office_access_rules(): void
    {
        $board = route('back-office.kitchen.index');
        $snapshot = route('back-office.kitchen.snapshot');

        $this->get($board)->assertRedirect(route('login'));
        $this->getJson($snapshot)->assertUnauthorized();

        $this->actingAs(User::factory()->create())->get($board)->assertForbidden();
        $this->getJson($snapshot)->assertForbidden();

        foreach (BackOfficeRole::cases() as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get(route($role->dashboardRoute()))->assertOk()->assertSee($board);
            $this->get($board)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('จอครัว');
            $this->getJson($snapshot)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        }

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'must_change_password' => true]));
        $this->get($board)->assertRedirect(route('back-office.password.change'));
        $this->getJson($snapshot)->assertForbidden();

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'back_office_suspended_at' => now()]));
        $this->getJson($snapshot)->assertUnauthorized();
    }

    public function test_qr_and_staff_orders_share_the_kitchen_flow_and_keep_their_original_items(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-23T07:45:00Z'));
        $qrRound = $this->openRound('โต๊ะริมประตู');
        $staffRound = $this->openRound('โต๊ะหน้าร้าน');
        $item = MenuItem::create(['name' => 'ส้มตำไทย', 'price_satang' => 6000, 'is_available' => true]);
        $spice = $item->options()->create(['type' => MenuOption::SPICE, 'name' => 'เผ็ดน้อย', 'price_delta_satang' => 0, 'position' => 0]);
        $addon = $item->options()->create(['type' => MenuOption::ADDON, 'name' => 'ไข่เค็ม', 'price_delta_satang' => 1000, 'position' => 1]);

        $qrOrder = $this->postJson(route('ordering.orders.store', $qrRound->qr_token), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $item->id, 'quantity' => 3, 'option_ids' => [$spice->id, $addon->id]]],
        ])->assertCreated()->json('id');

        $cook = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $staffOrder = $this->actingAs($cook)->postJson(route('back-office.orders.store', $staffRound), $this->payload($item, [$spice->id]))
            ->assertCreated()->json('id');
        $item->update(['name' => 'ชื่ออาหารล่าสุด']);
        $addon->update(['name' => 'ชื่อของเพิ่มล่าสุด']);

        $board = $this->get(route('back-office.kitchen.index'))->assertOk()
            ->assertSeeInOrder(['โต๊ะริมประตู', 'โต๊ะหน้าร้าน'])->assertSee('เผ็ดน้อย')->assertSee('เพิ่ม ไข่เค็ม')
            ->assertSee('×3')->assertSee('23/11 14:45')->assertSee('รอบโต๊ะ #'.$qrRound->id)
            ->assertSee('QR')->assertSee('Mobile POS')->assertDontSee('ชื่ออาหารล่าสุด')->assertDontSee('ชื่อของเพิ่มล่าสุด')
            ->assertDontSee($qrRound->qr_token)->assertDontSee('฿');
        $this->assertOrderStatusShown($board->getContent(), $qrOrder, 'pending');
        $this->assertOrderStatusShown($board->getContent(), $staffOrder, 'pending');

        foreach (['accepted', 'preparing', 'ready', 'served'] as $status) {
            foreach ([$qrOrder, $staffOrder] as $orderId) {
                $this->patchJson(route('back-office.orders.update', $orderId), ['status' => $status])
                    ->assertOk()->assertExactJson(['changed' => true]);
                $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => $status]);
            }

            $html = $this->snapshot();
            $reloaded = $this->get(route('back-office.kitchen.index'))->assertOk()->getContent();
            foreach ([$qrOrder, $staffOrder] as $orderId) {
                if ($status === 'served') {
                    $this->assertStringNotContainsString('data-order-id="'.$orderId.'"', $html);
                    $this->assertStringNotContainsString('data-order-id="'.$orderId.'"', $reloaded);
                } else {
                    $this->assertOrderStatusShown($html, $orderId, $status);
                    $this->assertOrderStatusShown($reloaded, $orderId, $status);
                }
            }
        }
    }

    public function test_payments_keep_unfinished_orders_on_the_board_until_the_last_order_is_served(): void
    {
        $round = $this->openRound('โต๊ะจ่ายแล้ว');
        $otherRound = $this->openRound('โต๊ะยกเลิก');
        $item = MenuItem::create(['name' => 'ไก่ย่าง', 'price_satang' => 8000, 'is_available' => true]);
        $first = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $second = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $id = $this->actingAs($first)->postJson(route('back-office.orders.store', $round), $this->payload($item))->json('id');
        $last = $this->postJson(route('back-office.orders.store', $round), $this->payload($item))->assertCreated()->json('id');
        $cancelled = $this->postJson(route('back-office.orders.store', $otherRound), $this->payload($item))->json('id');
        $url = route('back-office.orders.update', $id);

        $this->patchJson($url, ['status' => 'accepted'])->assertOk()->assertJsonPath('changed', true);
        $this->actingAs($second)->patchJson($url, ['status' => 'accepted'])->assertOk()->assertJsonPath('changed', false);
        $this->patchJson($url, ['status' => 'ready'])->assertConflict();
        $this->patchJson($url, ['status' => 'preparing'])->assertOk()->assertJsonPath('changed', true);
        $this->actingAs($first)->patchJson($url, ['status' => 'accepted'])->assertConflict();
        $this->assertOrderStatusShown($this->snapshot(), $id, 'preparing');

        $this->actingAs($second)->patch(route('back-office.orders.cancel', $cancelled))->assertRedirect();
        $paymentPage = route('back-office.payments.index', ['session' => $round->id]);
        $quote = $this->get($paymentPage)->assertOk()->viewData('quote');
        $this->post(route('back-office.payments.confirm', $round), [
            'quote_version' => $quote->version(), 'received_baht' => '160',
        ])->assertSessionHasNoErrors();

        $this->assertNull($round->fresh()->closed_at);
        $this->get($paymentPage)->assertOk()->assertSee('ยืนยันแล้ว · รอเสิร์ฟให้ครบ');
        $this->assertOrderStatusShown($this->snapshot(), $id, 'preparing');
        $this->assertOrderStatusShown($this->snapshot(), $last, 'pending');
        $this->patchJson($url, ['status' => 'ready'])->assertOk();
        $this->assertOrderStatusShown($this->snapshot(), $id, 'ready');
        $this->patchJson($url, ['status' => 'served'])->assertOk();
        $this->assertNull($round->fresh()->closed_at);
        $this->assertTrue($round->table->activeSession()->sole()->is($round));

        $lastUrl = route('back-office.orders.update', $last);
        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson($lastUrl, ['status' => $status])->assertOk();
            $this->assertOrderStatusShown($this->snapshot(), $last, $status);
        }
        $this->patchJson($lastUrl, ['status' => 'served'])->assertOk();
        $this->assertNotNull($round->fresh()->closed_at);
        $this->assertNull($round->table->activeSession()->first());
        $this->get($paymentPage)->assertOk()->assertSee('ยืนยันแล้ว · ปิดรอบแล้ว');
        $this->assertDatabaseCount('payments', 1);
        $html = $this->snapshot();
        $this->assertStringNotContainsString('data-order-id="'.$id.'"', $html);
        $this->assertStringNotContainsString('data-order-id="'.$last.'"', $html);
        $this->assertStringNotContainsString('data-order-id="'.$cancelled.'"', $html);
    }

    private function snapshot(): string
    {
        return $this->getJson(route('back-office.kitchen.snapshot'))->assertOk()->json('html');
    }

    private function assertOrderStatusShown(string $html, int $orderId, string $status): void
    {
        $this->assertMatchesRegularExpression('/data-order-id="'.$orderId.'"\s+data-status="'.$status.'"/', $html);
    }

    private function openRound(string $name): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => $name]));
    }

    private function payload(MenuItem $item, array $options = []): array
    {
        return [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'option_ids' => $options]],
        ];
    }
}
