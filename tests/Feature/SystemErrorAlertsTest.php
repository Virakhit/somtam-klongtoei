<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\Table;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SystemErrorAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_failures_store_only_the_latest_time_per_fixed_category(): void
    {
        config(['app.debug' => false, 'logging.default' => 'null']);
        Route::post('/fixture/orders/{token}', function () {
            throw new RuntimeException('fixture-private-message');
        })->name('ordering.orders.fixture');
        Route::get('/fixture/payment', fn () => response('fixture-body', 502))->name('back-office.payments.fixture');
        Route::get('/fixture/general', fn () => response('', 503));

        $this->travelTo(now('UTC')->setDate(2026, 11, 23)->setTime(10, 0));
        $this->postJson('/fixture/orders/fixture-token?customer=fixture-name', ['password' => 'fixture-form'])
            ->assertInternalServerError()->assertDontSee('fixture-private-message');
        $this->get('/fixture/payment')->assertStatus(502)->assertContent('fixture-body');
        $this->get('/fixture/general')->assertServiceUnavailable();
        $this->travel(2)->minutes();
        $this->postJson('/fixture/orders/second-token')->assertInternalServerError();

        $this->travelBack();
        $this->travelTo(now('UTC')->setDate(2026, 11, 23)->setTime(10, 1));
        $this->postJson('/fixture/orders/earlier-token')->assertInternalServerError();

        $this->assertEqualsCanonicalizing(['category', 'occurred_at'], Schema::getColumnListing('system_error_alerts'));
        $this->assertDatabaseCount('system_error_alerts', 3);
        $this->assertDatabaseHas('system_error_alerts', ['category' => 'orders', 'occurred_at' => '2026-11-23 10:02:00']);
        $this->assertDatabaseHas('system_error_alerts', ['category' => 'application', 'occurred_at' => '2026-11-23 10:00:00']);
        $this->assertDatabaseHas('system_error_alerts', ['category' => 'payments', 'occurred_at' => '2026-11-23 10:00:00']);

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Admin]))
            ->getJson(route('back-office.system-alerts.index'))
            ->assertExactJson(['alerts' => [
                ['category' => 'ระบบสั่งอาหาร', 'occurred_at' => '23/11/2026 17:02:00'],
                ['category' => 'ระบบทั่วไป', 'occurred_at' => '23/11/2026 17:00:00'],
                ['category' => 'ระบบชำระเงิน', 'occurred_at' => '23/11/2026 17:00:00'],
            ]]);
    }

    public function test_only_admin_and_shop_can_see_the_dashboard_alert_and_read_the_feed(): void
    {
        $url = route('back-office.system-alerts.index');
        DB::table('system_error_alerts')->insert(['category' => 'payments', 'occurred_at' => now('UTC')]);
        $this->get($url)->assertRedirect(route('login'));
        $this->getJson($url)->assertUnauthorized();
        foreach ([null, BackOfficeRole::Employee] as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get($url)->assertForbidden()->assertDontSee('ระบบชำระเงิน');
            $this->getJson($url)->assertForbidden()->assertJsonMissingPath('alerts');
        }
        $this->get(route('back-office.employee'))->assertOk()->assertDontSee('data-system-alerts', false);

        foreach ([BackOfficeRole::Admin, BackOfficeRole::Shop] as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get(route($role->dashboardRoute()))->assertOk()->assertSee('data-system-alerts', false)
                ->assertSee('/back-office/system-alerts');
            $this->get($url)->assertOk()->assertSee('ระบบชำระเงิน')->assertHeader('Cache-Control', 'no-store, private');
            $this->getJson($url)->assertOk()->assertJsonPath('alerts.0.category', 'ระบบชำระเงิน')
                ->assertHeader('Cache-Control', 'no-store, private');
        }
        $this->assertDatabaseCount('system_error_alerts', 1);
    }

    public function test_suspended_and_password_change_accounts_cannot_read_alerts(): void
    {
        $url = route('back-office.system-alerts.index');
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Admin, 'back_office_suspended_at' => now()]))
            ->getJson($url)->assertUnauthorized()->assertJsonMissingPath('alerts');
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop, 'must_change_password' => true]))
            ->getJson($url)->assertForbidden()->assertJsonMissingPath('alerts');
        $this->assertDatabaseEmpty('system_error_alerts');
    }

    public function test_validation_and_normal_order_and_checkout_requests_do_not_record_errors(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'Fixture']));
        $menuItem = MenuItem::create(['name' => 'Fixture item', 'price_satang' => 7000]);
        $token = $round->qr_token;

        $this->get(route('ordering.orders.create', $token))->assertOk()->assertDontSee('system-alerts');
        $this->postJson(route('ordering.orders.store', $token), [])->assertUnprocessable();
        $this->postJson(route('ordering.orders.store', $token), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menuItem->id, 'quantity' => 1]],
        ])->assertCreated();
        $this->get(route('ordering.payments.show', $token))->assertOk()->assertSee('70.00')->assertDontSee('system-alerts');
        $this->get(route('ordering.payments.show', 'fixture-invalid'))->assertNotFound();
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]));
        $quote = $this->get(route('back-office.payments.index'))->assertOk()->assertDontSee('system-alerts')->viewData('quote');
        $confirm = route('back-office.payments.confirm', $round);
        $this->post($confirm, [])->assertSessionHasErrors('checkout');
        $this->post($confirm, ['quote_version' => $quote->version(), 'received_baht' => '70'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['table_session_id' => $round->id, 'net_satang' => 7000]);
        $this->assertDatabaseEmpty('system_error_alerts');
    }

    public function test_alert_storage_failure_preserves_the_original_response_and_does_not_report_itself(): void
    {
        // Rename only the fixture table so reads and writes fail without affecting other application tables.
        Schema::rename('system_error_alerts', 'offline_alerts');
        Route::get('/fixture/unavailable', fn () => response('fixture-original', 502, ['X-Fixture' => 'original']));
        $this->get('/fixture/unavailable')->assertStatus(502)->assertContent('fixture-original')
            ->assertHeader('X-Fixture', 'original');

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]))
            ->getJson(route('back-office.system-alerts.index'))->assertServiceUnavailable()->assertExactJson(['alerts' => null]);
        $this->get(route('back-office.shop'))->assertOk();

        Schema::rename('offline_alerts', 'system_error_alerts');
        // A failure on the feed itself must not generate a new alert even when storage works.
        Route::get('/fixture/alerts', fn () => response('', 500))->name('back-office.system-alerts.fixture');
        $this->get('/fixture/alerts')->assertInternalServerError();
        $this->assertDatabaseEmpty('system_error_alerts');
    }
}
