<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Http\Middleware\RejectSuspendedBackOfficeSession;
use App\Models\MenuItem;
use App\Models\Table;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeAccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a-staff-passphrase';

    public function test_admin_created_employee_can_place_pos_orders_and_must_log_in_again_after_reactivation(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ POS']));
        $item = MenuItem::create(['name' => 'ส้มตำไทย', 'price_satang' => 7400, 'is_available' => true]);
        $create = route('back-office.accounts.create');
        $pos = route('back-office.orders.create', $round);

        $this->actingAs($admin)->get(route('back-office.accounts.index'))
            ->assertOk()->assertSee($create);
        $this->get($create)->assertOk()->assertSee('name="username"', false)->assertSee('name="password"', false)
            ->assertDontSee('name="name"', false)->assertDontSee('name="email"', false)->assertDontSee('name="password_confirmation"', false);
        $this->post(route('back-office.accounts.store'), ['username' => 'New_Staff', 'password' => self::PASSWORD, 'must_change_password' => true])
            ->assertSessionHasNoErrors();
        $employee = User::where('username', 'new_staff')->firstOrFail();
        $this->assertSame('new_staff', $employee->name);
        $this->assertSame(BackOfficeRole::Employee, $employee->back_office_role);
        $this->assertFalse($employee->must_change_password);
        $this->assertFalse($employee->isBackOfficeSuspended());
        $this->assertNull($employee->email);
        $this->assertTrue(Hash::check(self::PASSWORD, $employee->password));
        $this->patch(route('back-office.accounts.update', $employee), ['name' => 'พนักงานทดสอบ'])
            ->assertRedirect(route('back-office.accounts.edit', $employee));
        $this->get(route('back-office.accounts.index', ['q' => 'NEW_staff']))
            ->assertOk()->assertSee('พนักงานทดสอบ')->assertSee('new_staff');

        $this->forgetBrowserSession();
        $login = $this->post(route('employee.login.store'), ['username' => 'NEW_staff', 'password' => self::PASSWORD, 'remember' => '1'])
            ->assertRedirect(route('back-office.employee'));
        $sessionName = config('session.cookie');
        $rememberName = Auth::guard('web')->getRecallerName();
        $sessionCookie = $login->getCookie($sessionName, false)->getValue();
        $rememberCookie = $login->getCookie($rememberName, false)->getValue();
        $rememberToken = $employee->fresh()->getRememberToken();

        $this->get(route('back-office.employee'))->assertOk()->assertSee('เปิด Mobile POS')->assertSee(route('back-office.orders.index'))
            ->assertSee($pos)->assertSee(route('back-office.payments.index', ['session' => $round->id]));
        $this->get(route('back-office.orders.index', ['table_session_id' => $round->id]))->assertOk()->assertSee($pos);
        $this->get($pos)->assertOk()->assertSee('Mobile POS')->assertSee($item->name);
        $orderId = $this->postJson(route('back-office.orders.store', $round), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json('id');
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'placed_by' => $employee->id, 'source' => OrderSource::MobilePos->value]);

        $this->forgetBrowserSession();
        $this->actingAs($admin)->patch(route('back-office.accounts.suspend', $employee))
            ->assertRedirect(route('back-office.accounts.edit', $employee));
        $employee->refresh();
        $version = $employee->back_office_session_version;
        $this->assertTrue($employee->isBackOfficeSuspended());
        $this->assertNotNull($version);
        $this->assertNotSame($rememberToken, $employee->getRememberToken());
        $this->assertDatabaseMissing('sessions', ['user_id' => $employee->id]);
        $this->get(route('back-office.accounts.edit', $employee))->assertOk()->assertSee('เปิดใช้งาน');

        $this->forgetBrowserSession();
        $this->call('GET', $pos, [], [$sessionName => $sessionCookie, $rememberName => $rememberCookie])
            ->assertRedirect(route('login'));
        $this->post(route('employee.login.store'), ['username' => 'new_staff', 'password' => self::PASSWORD])
            ->assertRedirect(route('employee.login'))->assertSessionHasErrors('login');

        $this->forgetBrowserSession();
        $this->actingAs($admin)->patch(route('back-office.accounts.activate', $employee))
            ->assertRedirect(route('back-office.accounts.edit', $employee));
        $this->assertFalse($employee->fresh()->isBackOfficeSuspended());
        $this->assertSame($version, $employee->fresh()->back_office_session_version);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'placed_by' => $employee->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $employee->id]);

        $this->forgetBrowserSession();
        $this->call('GET', $pos, [], [$sessionName => $sessionCookie, $rememberName => $rememberCookie])
            ->assertRedirect(route('login'));
        $this->post(route('employee.login.store'), ['username' => 'new_staff', 'password' => self::PASSWORD])
            ->assertRedirect(route('back-office.employee'))->assertSessionHas(RejectSuspendedBackOfficeSession::SESSION_VERSION, $version);
        $this->get($pos)->assertOk()->assertSee('Mobile POS');
    }

    public function test_a_session_that_survived_in_a_non_database_store_remains_revoked_after_reactivation(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'email' => 'old@example.test']);
        $login = $this->post(route('employee.login.store'), ['username' => $employee->email, 'password' => 'password'])
            ->assertRedirect(route('back-office.employee'));
        $name = config('session.cookie');
        $cookie = $login->getCookie($name, false)->getValue();

        $this->forgetBrowserSession();
        $this->actingAs($admin)->patch(route('back-office.accounts.suspend', $employee))->assertRedirect();
        $this->patch(route('back-office.accounts.activate', $employee))->assertRedirect();

        $this->forgetBrowserSession();
        $this->call('GET', route('back-office.employee'), [], [$name => $cookie])->assertRedirect(route('employee.login'));
        $this->assertGuest();
    }

    public function test_legacy_employee_email_preserves_first_password_change(): void
    {
        $employee = User::factory()->create([
            'back_office_role' => BackOfficeRole::Employee,
            'email' => 'Legacy@example.test',
            'must_change_password' => true,
        ]);
        $this->get(route('employee.login'))->assertOk()->assertSee('name="username"', false)->assertDontSee('name="email"', false);
        $this->post(route('employee.login.store'), ['username' => 'legacy@example.test', 'password' => 'password'])
            ->assertRedirect(route('back-office.password.change'));
        $this->get(route('back-office.orders.index'))->assertRedirect(route('back-office.password.change'));
        $this->put(route('back-office.password.update'), ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertRedirect(route('back-office.employee'));
        $this->get(route('back-office.orders.index'))->assertOk();
        $this->assertFalse($employee->fresh()->must_change_password);
    }

    public function test_username_is_normalized_and_unique_in_the_database(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->actingAs($admin)->post(route('back-office.accounts.store'), ['username' => 'duplicate', 'password' => self::PASSWORD])
            ->assertSessionHasNoErrors();
        $this->from(route('back-office.accounts.create'))->post(route('back-office.accounts.store'), [
            'username' => 'DUPLICATE', 'password' => self::PASSWORD,
        ])->assertRedirect(route('back-office.accounts.create'))->assertSessionHasErrors(['username' => 'ชื่อผู้ใช้นี้มีบัญชีอื่นใช้งานอยู่']);
        $this->assertNull(session()->getOldInput('password'));
        $this->assertSame(1, User::where('username', 'duplicate')->count());

        $this->expectException(UniqueConstraintViolationException::class);
        User::factory()->create(['username' => 'duplicate', 'email' => null, 'back_office_role' => BackOfficeRole::Employee]);
    }

    public function test_employee_creation_hashes_the_chosen_password_even_if_it_looks_like_a_hash(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $password = Hash::make('another-passphrase');

        $this->actingAs($admin)->post(route('back-office.accounts.store'), ['username' => 'password_example', 'password' => $password])
            ->assertSessionHasNoErrors();

        $employee = User::where('username', 'password_example')->firstOrFail();
        $this->assertNotSame($password, $employee->password);
        $this->assertTrue(Hash::check($password, $employee->password));
    }

    public function test_creation_rejects_roles_and_username_accounts_keep_employee_access(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->actingAs($admin)->postJson(route('back-office.accounts.store'), [
            'username' => 'injection', 'password' => self::PASSWORD, 'role' => 'admin', 'back_office_role' => 'shop',
        ])->assertUnprocessable()->assertJsonValidationErrors(['role', 'back_office_role']);
        $this->assertDatabaseMissing('users', ['username' => 'injection']);
        $this->postJson(route('back-office.accounts.store'), ['username' => 'a@b', 'password' => str_repeat('ก', 25)])
            ->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
        $employee = User::factory()->create(['username' => 'regular', 'email' => null, 'back_office_role' => BackOfficeRole::Employee]);
        $this->patchJson(route('back-office.accounts.update', $employee), ['name' => 'Regular', 'back_office_role' => 'admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('back_office_role');
        $this->assertSame(BackOfficeRole::Employee, $employee->fresh()->back_office_role);
    }

    public function test_only_admins_can_create_or_reactivate_employees(): void
    {
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'back_office_suspended_at' => now()]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $create = route('back-office.accounts.create');
        $store = route('back-office.accounts.store');
        $activate = route('back-office.accounts.activate', $employee);
        $credentials = ['username' => 'denied', 'password' => self::PASSWORD];

        $this->get($create)->assertRedirect(route('login'));
        $this->post($store, $credentials)->assertRedirect(route('login'));
        $this->patch($activate)->assertRedirect(route('login'));
        $this->actingAs($shop)->get(route('back-office.accounts.index'))->assertOk()->assertDontSee($create);
        $this->get(route('back-office.accounts.edit', $employee))->assertOk()->assertDontSee($activate);

        foreach ([$shop, User::factory()->create(['back_office_role' => BackOfficeRole::Employee]), User::factory()->create()] as $actor) {
            $this->actingAs($actor)->get($create)->assertForbidden();
            $this->post($store, $credentials)->assertForbidden();
            $this->patch($activate)->assertForbidden();
        }

        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->actingAs($admin)->patch(route('back-office.accounts.activate', $shop))->assertForbidden();
        $this->patch(route('back-office.accounts.activate', $admin))->assertForbidden();
        $this->assertTrue($employee->fresh()->isBackOfficeSuspended());
        $this->assertDatabaseMissing('users', ['username' => 'denied']);
    }

    public function test_username_login_uses_the_existing_case_insensitive_rate_limit_key(): void
    {
        User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'username' => 'limited', 'email' => null]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('employee.login.store'), ['username' => 'LIMITED', 'password' => 'wrong'])
                ->assertSessionHasErrors('login');
        }
        $this->post(route('employee.login.store'), ['username' => 'limited', 'password' => 'password'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post(route('employee.login.store'), ['username' => 'limited', 'password' => 'password'])
            ->assertRedirect(route('back-office.employee'));
    }

    private function forgetBrowserSession(): void
    {
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $session = app('session.store');
        $session->flush();
        $session->setExists(false);
    }
}
