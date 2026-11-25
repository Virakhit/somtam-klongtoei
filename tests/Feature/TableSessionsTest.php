<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class TableSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_back_office_roles_can_view_tables_and_open_sessions(): void
    {
        $table = Table::create(['name' => 'โต๊ะ A1']);
        $index = route('back-office.tables.index');
        $open = route('back-office.tables.sessions.store', $table);
        $session = app(TableSessionService::class)->open($table);
        $qr = route('back-office.tables.sessions.qr', $session);

        $this->get($index)->assertRedirect(route('login'));
        $this->get($qr)->assertRedirect(route('login'));
        $this->post($open)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($index)->assertForbidden();
        $this->get($qr)->assertForbidden();
        $this->post($open)->assertForbidden();

        foreach (BackOfficeRole::cases() as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get($index)->assertOk()->assertSee($table->name);
            $this->post($open)->assertRedirect();
            $this->get(route('back-office.tables.history', $table))->assertOk();
        }

        $this->assertDatabaseCount('table_sessions', 1);
    }

    public function test_only_shop_and_admin_can_add_tables(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $store = route('back-office.tables.store');

        $this->actingAs($employee)->post($store, ['name' => 'โต๊ะพนักงาน'])->assertForbidden();
        $this->get(route('back-office.tables.index'))->assertDontSee('เพิ่มโต๊ะ');

        $this->actingAs($shop)->post($store, ['name' => 'โต๊ะ B1'])->assertRedirect(route('back-office.tables.index'));
        $this->actingAs($admin)->post($store, ['name' => 'โต๊ะ B2'])->assertRedirect(route('back-office.tables.index'));
        $this->post($store, ['name' => 'โต๊ะ B1'])->assertSessionHasErrors('name');
        $this->post($store, ['name' => '  '])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('tables', 2);
    }

    public function test_repeat_open_requests_return_the_same_session_and_show_only_its_qr(): void
    {
        $table = Table::create(['name' => 'โต๊ะ C1']);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($employee);

        $this->get(route('back-office.tables.index'))->assertSee('เปิดรอบโต๊ะ');
        $open = route('back-office.tables.sessions.store', $table);
        $first = $this->post($open)->assertRedirect();
        $session = $table->activeSession()->sole();
        $qr = route('back-office.tables.sessions.qr', $session);

        $first->assertRedirect($qr);
        $this->post($open)->assertRedirect($qr);
        $this->assertDatabaseCount('table_sessions', 1);
        $this->get(route('back-office.tables.index'))
            ->assertSee('เปิดรอบอยู่')
            ->assertSee($qr)
            ->assertDontSee($session->qr_token);

        $this->assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/', $session->qr_token);
        $this->assertNotSame($session->qr_token, $session->getRawOriginal('qr_token'));
        $this->assertArrayNotHasKey('qr_token', $session->toArray());
        $this->get($qr)->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-table-qr-dialog open', false)
            ->assertSeeInOrder(['หน้ากว้างกระดาษ', '58 มม.', '80 มม.'])
            ->assertSee('data-table-qr-print', false)
            ->assertSee('พิมพ์ใบ QR')
            ->assertSee($table->name)
            ->assertSee(route('ordering.tables.resolve', ['token' => $session->qr_token]));

        $filters = ['q' => $table->name, 'status' => 'available'];
        $filteredQr = route('back-office.tables.sessions.qr', ['tableSession' => $session, ...$filters]);
        $this->post(route('back-office.tables.sessions.store', ['table' => $table, ...$filters]))
            ->assertRedirect($filteredQr);
        $this->get($filteredQr)->assertOk()
            ->assertSee('href="'.e(route('back-office.tables.index', $filters)).'" data-table-qr-close', false);
    }

    public function test_database_rejects_a_second_open_session_for_the_same_table(): void
    {
        $table = Table::create(['name' => 'โต๊ะ D1']);
        app(TableSessionService::class)->open($table);

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('table_sessions')->insert([
            'table_id' => $table->id,
            'qr_token' => 'ciphertext',
            'qr_token_hash' => hash('sha256', 'different-token'),
            'opened_at' => now(),
        ]);
    }

    public function test_qr_dialog_uses_the_lan_origin_only_in_development(): void
    {
        $session = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะ LAN']));
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $preview = route('back-office.tables.sessions.qr', $session, absolute: false);
        $orderPath = route('ordering.tables.resolve', ['token' => $session->qr_token], absolute: false);
        config(['dev.origin' => 'http://192.168.50.40:8008']);

        $this->actingAs($employee)->get('http://localhost:8008'.$preview)->assertOk()
            ->assertSee('href="http://192.168.50.40:8008'.$orderPath.'" rel="noreferrer" data-table-order-link', false)
            ->assertDontSee('href="http://localhost:8008'.$orderPath.'"', false);

        $this->app->instance('env', 'production');
        $this->get('https://orders.example.test'.$preview)->assertOk()
            ->assertSee('href="https://orders.example.test'.$orderPath.'" rel="noreferrer" data-table-order-link', false);
    }

    public function test_qr_opens_only_its_current_round_and_closed_qr_goes_to_thanks(): void
    {
        $table = Table::create(['name' => 'โต๊ะ E1']);
        $sessions = app(TableSessionService::class);
        $first = $sessions->open($table);
        $qr = route('ordering.tables.resolve', ['token' => $first->qr_token]);

        $this->assertTrue($sessions->resolveToken($first->qr_token)->table->is($table));
        $response = $this->get($qr)->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        if (Route::has('ordering.orders.create')) {
            $response->assertRedirect(route('ordering.orders.create', ['token' => $first->qr_token]));
        } else {
            $response->assertOk()->assertSee($table->name)->assertDontSee($first->qr_token);
        }

        $this->get(route('ordering.tables.resolve', ['token' => 'invalid']))->assertNotFound();
        $this->get(route('ordering.tables.resolve', ['token' => str_repeat('0', 64)]))->assertNotFound();

        DB::transaction(fn () => $sessions->closeAfterPayment($first->id, now()));
        $second = $sessions->open($table);

        $this->assertNotSame($first->qr_token, $second->qr_token);
        $this->assertSame($second->id, $sessions->resolveToken($second->qr_token)->id);
        $this->assertNull($sessions->resolveToken($first->qr_token));
        $this->get($qr)->assertRedirect(route('ordering.orders.thanks', $first->qr_token))
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]));
        $this->get(route('back-office.tables.sessions.qr', $first))->assertGone()
            ->assertDontSee($qr)->assertDontSee('data-table-qr-print', false);
        $this->get(route('back-office.tables.history', $table))->assertOk()
            ->assertSee('ปิดแล้ว')->assertSee('เปิดรอบอยู่')->assertDontSee($first->qr_token);
        $this->assertDatabaseCount('table_sessions', 2);
    }

    public function test_rolling_back_the_calling_transaction_keeps_the_session_and_qr_open(): void
    {
        $sessions = app(TableSessionService::class);
        $session = $sessions->open(Table::create(['name' => 'โต๊ะ F1']));

        try {
            DB::transaction(function () use ($sessions, $session): never {
                $sessions->closeAfterPayment($session->id, now());
                throw new RuntimeException('Rollback');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback', $exception->getMessage());
        }

        $this->assertNull(TableSession::findOrFail($session->id)->closed_at);
        $this->assertSame($session->id, $sessions->resolveToken($session->qr_token)->id);
    }

    public function test_dashboard_module_links_show_only_registered_indexes_allowed_for_the_role(): void
    {
        $modules = [
            'tables' => true, 'menu' => true, 'orders' => true, 'payments' => true,
            'promotions' => false, 'reports' => false, 'reviews' => true, 'accounts' => false,
        ];

        foreach (BackOfficeRole::cases() as $role) {
            $user = User::factory()->create(['back_office_role' => $role]);
            $dashboard = $this->actingAs($user)->get(route($role->dashboardRoute()))->assertOk();
            $visible = [];

            foreach ($modules as $module => $employeeCanView) {
                $name = "back-office.{$module}.index";
                $url = url("back-office/{$module}");

                if (Route::has($name) && ($employeeCanView || $role !== BackOfficeRole::Employee)) {
                    $visible[] = 'href="'.route($name).'"';
                } else {
                    $dashboard->assertDontSee('href="'.$url.'"', false);
                }
            }

            $dashboard->assertSeeInOrder($visible, false);
        }
    }
}
