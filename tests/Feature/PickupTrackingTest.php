<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Table;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PickupTrackingTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([true], 'JSON')]
    #[TestWith([false], 'redirect')]
    public function test_replaying_an_older_pickup_leaves_the_latest_tracking_link_in_place(bool $json): void
    {
        $menu = $this->menu();
        $store = route('takeaway.store');
        $this->useBrowser(Str::random(40));
        $first = $this->payload($menu);
        $second = $this->payload($menu);

        if ($json) {
            $firstOrder = $this->postJson($store, $first)->assertCreated()->assertJsonPath('replayed', false)->json();
            $firstStatus = $firstOrder['status_url'];
            $latestStatus = $this->postJson($store, $second)->assertCreated()->json('status_url');
            $this->postJson($store, $first)->assertOk()
                ->assertJsonPath('id', $firstOrder['id'])->assertJsonPath('status_url', $firstStatus)
                ->assertJsonPath('replayed', true);
        } else {
            $firstStatus = $this->post($store, $first)->assertStatus(302)->headers->get('Location');
            $latestStatus = $this->post($store, $second)->assertStatus(302)->headers->get('Location');
            $this->post($store, $first)->assertStatus(302)->assertRedirect($firstStatus);
        }

        $this->assertDatabaseCount('orders', 2);
        $this->assertNotSame($firstStatus, $latestStatus);
        $this->get($firstStatus)->assertOk();
        $this->get(route('takeaway.index'))->assertOk()
            ->assertSee('href="'.parse_url($latestStatus, PHP_URL_PATH).'">ติดตามออเดอร์ล่าสุด', false)
            ->assertDontSee('href="'.parse_url($firstStatus, PHP_URL_PATH).'">ติดตามออเดอร์ล่าสุด', false);
    }

    public function test_pickup_tracking_quota_is_independent_for_browsers_on_the_same_ip(): void
    {
        $this->freezeTime();
        $menu = $this->menu();
        $firstBrowser = Str::random(40);
        $secondBrowser = Str::random(40);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->useBrowser($firstBrowser);
        $firstStatus = $this->createOrder($menu);
        $this->useBrowser($secondBrowser);
        $secondStatus = $this->createOrder($menu);

        $this->get($firstStatus)->assertNotFound();
        $this->getJson($firstStatus)->assertNotFound()->assertJsonMissingPath('status');
        $this->useBrowser($firstBrowser);
        for ($i = 0; $i < 60; $i++) {
            $this->getJson($firstStatus)->assertOk();
        }
        $this->getJson($firstStatus)->assertTooManyRequests()->assertHeader('Retry-After', '60');

        $this->useBrowser($secondBrowser);
        for ($i = 0; $i < 58; $i++) {
            $this->getJson($secondStatus)->assertOk()->assertJsonPath('status', 'pending');
        }
        $this->getJson($secondStatus)->assertTooManyRequests()->assertHeader('Retry-After', '60');

        $this->travel(60)->seconds();
        $this->getJson($secondStatus)->assertOk();
        $this->useBrowser($firstBrowser);
        $this->getJson($firstStatus)->assertOk();
    }

    public function test_order_history_and_submissions_have_separate_quotas_for_each_browser_on_the_tunnel(): void
    {
        $this->freezeTime();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'A1']));
        $menu = $this->menu();

        foreach ([Str::random(40), Str::random(40)] as $browser) {
            $this->useBrowser($browser);
            $this->get(route('ordering.orders.index', $round->qr_token))->assertOk()->assertHeader('X-RateLimit-Remaining', '179');
            $this->postJson(route('ordering.orders.store', $round->qr_token), $this->payload($menu))
                ->assertCreated()->assertHeader('X-RateLimit-Remaining', '29');
            $this->postJson(route('takeaway.store'), $this->payload($menu))
                ->assertCreated()->assertHeader('X-RateLimit-Remaining', '19');
        }
    }

    public function test_pickup_tracking_has_a_shared_ceiling_across_ips(): void
    {
        $this->freezeTime();
        $menu = $this->menu();

        for ($browser = 1; $browser <= 10; $browser++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$browser]);
            $this->useBrowser(Str::random(40));
            $status = $this->createOrder($menu);
            for ($i = 0; $i < 60; $i++) {
                $this->getJson($status)->assertOk();
            }
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1']);
        $this->useBrowser(Str::random(40));
        $status = $this->createOrder($menu);
        $this->getJson($status)->assertTooManyRequests()->assertHeader('Retry-After', '60');

        $this->travel(60)->seconds();
        $this->getJson($status)->assertOk()->assertJsonPath('status', 'pending');
    }

    private function useBrowser(string $sessionId): void
    {
        $this->app['session']->flush();
        $this->withCookie(config('session.cookie'), $sessionId)->withCredentials();
    }

    private function menu(): MenuItem
    {
        return MenuItem::create(['name' => 'ตำไทยกลับบ้าน', 'price_satang' => 5500, 'is_available' => true]);
    }

    private function payload(MenuItem $menu): array
    {
        return ['request_id' => (string) Str::uuid(), 'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]]];
    }

    private function createOrder(MenuItem $menu): string
    {
        return $this->postJson(route('takeaway.store'), $this->payload($menu))->assertCreated()->json('status_url');
    }
}
