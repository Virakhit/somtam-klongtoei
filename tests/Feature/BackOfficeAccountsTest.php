<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackOfficeAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in_for_every_accounts_action(): void
    {
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);

        $this->get(route('back-office.accounts.index'))->assertRedirect(route('login'));
        $this->get(route('back-office.accounts.edit', $employee))->assertRedirect(route('login'));
        $this->patch(route('back-office.accounts.update', $employee))->assertRedirect(route('login'));
        $this->patch(route('back-office.accounts.suspend', $employee))->assertRedirect(route('login'));
    }

    public function test_shared_dashboard_navigation_links_to_accounts_only_for_shop_and_admin(): void
    {
        $link = 'href="'.route('back-office.accounts.index').'"';

        foreach (BackOfficeRole::cases() as $role) {
            $user = User::factory()->create(['back_office_role' => $role]);
            $response = $this->actingAs($user)->get(route($role->dashboardRoute()))->assertOk();

            if ($role === BackOfficeRole::Employee) {
                $response->assertDontSee($link, false);
            } else {
                $response->assertSee($link, false);
            }
        }
    }

    public function test_admin_account_filters_work_without_dashboard_shortcuts(): void
    {
        $today = CarbonImmutable::parse('2026-11-23', 'Asia/Bangkok');
        $this->travelTo($today->addHours(12));
        $start = $today->subDays(6)->utc();
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop, 'created_at' => $start]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'created_at' => $start->subSecond()]);
        $future = User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'created_at' => $today->addDay()->utc()]);

        $index = 'back-office.accounts.index';
        $dashboard = $this->actingAs($admin)->get(route('back-office.admin'))->assertOk();
        $dashboard->assertSee('href="'.route($index).'"', false)
            ->assertDontSee('class="workspace-nav__sections"', false)
            ->assertDontSee('class="workspace-shortcuts"', false);

        foreach ([$shop, $employee, $admin] as $account) {
            $url = route($index, ['account' => $account->back_office_role->value]);
            $this->get($url)->assertOk()
                ->assertViewHas('selectedRole', $account->back_office_role)
                ->assertSee($account->email);
        }

        $recentUrl = route($index, ['created' => 'last-7-days']);
        $this->get($recentUrl)->assertOk()->assertViewHas('recentOnly', true)
            ->assertSee($shop->email)->assertSee($admin->email)
            ->assertDontSee($employee->email)->assertDontSee($future->email);
    }

    #[DataProvider('permissions')]
    public function test_account_management_role_matrix(?BackOfficeRole $actorRole, BackOfficeRole $targetRole, bool $canManage): void
    {
        $actor = User::factory()->create(['back_office_role' => $actorRole]);
        $target = User::factory()->create(['back_office_role' => $targetRole]);
        $profile = ['name' => 'Updated Account', 'email' => $target->email];
        $this->actingAs($actor);

        $canList = in_array($actorRole, [BackOfficeRole::Admin, BackOfficeRole::Shop], true);
        $this->get(route('back-office.accounts.index'))->assertStatus($canList ? 200 : 403);
        $this->get(route('back-office.accounts.edit', $target))->assertStatus($canManage ? 200 : 403);
        $this->patch(route('back-office.accounts.update', $target), $profile)->assertStatus($canManage ? 302 : 403);
        $this->patch(route('back-office.accounts.suspend', $target))->assertStatus($canManage ? 302 : 403);

        $this->assertSame($canManage ? $profile['name'] : $target->name, $target->fresh()->name);
        $this->assertSame($canManage, $target->fresh()->isBackOfficeSuspended());
    }

    public static function permissions(): array
    {
        return [
            'admin to admin' => [BackOfficeRole::Admin, BackOfficeRole::Admin, true],
            'admin to shop' => [BackOfficeRole::Admin, BackOfficeRole::Shop, true],
            'admin to employee' => [BackOfficeRole::Admin, BackOfficeRole::Employee, true],
            'shop to admin' => [BackOfficeRole::Shop, BackOfficeRole::Admin, false],
            'shop to shop' => [BackOfficeRole::Shop, BackOfficeRole::Shop, false],
            'shop to employee' => [BackOfficeRole::Shop, BackOfficeRole::Employee, true],
            'employee to employee' => [BackOfficeRole::Employee, BackOfficeRole::Employee, false],
            'account without role to employee' => [null, BackOfficeRole::Employee, false],
        ];
    }

    public function test_search_and_filters_only_show_manageable_accounts(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop, 'name' => 'ทีมหน้าร้าน']);
        $active = User::factory()->create(['back_office_role' => BackOfficeRole::Employee, 'email' => 'front@example.test']);
        $suspended = User::factory()->create([
            'back_office_role' => BackOfficeRole::Employee,
            'name' => 'ทีมหน้าร้าน 50%',
            'back_office_suspended_at' => now(),
        ]);
        $customer = User::factory()->create(['name' => 'ทีมหน้าร้าน']);
        $index = 'back-office.accounts.index';

        $this->actingAs($admin)->get(route($index, ['q' => 'ทีมหน้าร้าน']))
            ->assertOk()->assertSee($shop->email)->assertSee($suspended->email)
            ->assertDontSee($customer->email)->assertDontSee($active->email);
        $this->get(route($index, ['account' => 'employee', 'status' => 'active', 'q' => 'FRONT@']))
            ->assertOk()->assertSee($active->email)->assertDontSee($suspended->email);
        $this->get(route($index, ['account' => 'employee', 'status' => 'suspended', 'q' => '50%']))
            ->assertOk()->assertSee($suspended->email)->assertDontSee($active->email);
        $this->get(route($index, ['q' => '%']))
            ->assertOk()->assertSee($suspended->email)->assertDontSee($shop->email);
        $this->get(route($index, ['account' => ['shop'], 'status' => ['active'], 'q' => ['front']]))
            ->assertOk();
        $this->get(route('back-office.accounts.edit', $customer))->assertForbidden();
        $this->patch(route('back-office.accounts.update', $customer))->assertForbidden();
        $this->patch(route('back-office.accounts.suspend', $customer))->assertForbidden();

        $this->actingAs($shop)->get(route($index, ['account' => 'admin']))
            ->assertOk()->assertSee($active->email)->assertSee($suspended->email)
            ->assertDontSee($admin->email)->assertDontSee($shop->email)->assertDontSee($customer->email);
    }

    public function test_shop_cannot_promote_an_employee_and_admin_can_change_another_accounts_role(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $edit = route('back-office.accounts.edit', $employee);
        $update = route('back-office.accounts.update', $employee);
        $profile = ['name' => 'ชื่อใหม่', 'email' => 'new@example.test'];

        $this->actingAs($shop)->get($edit)->assertOk()->assertDontSee('name="back_office_role"', false);
        foreach ([BackOfficeRole::Shop, BackOfficeRole::Admin] as $role) {
            $this->patchJson($update, $profile + ['back_office_role' => $role->value])
                ->assertUnprocessable()->assertJsonValidationErrors('back_office_role');
        }
        $this->assertSame(BackOfficeRole::Employee, $employee->fresh()->back_office_role);
        $this->assertSame($employee->email, $employee->fresh()->email);

        $this->actingAs($admin)->get($edit)->assertOk()->assertSee('name="back_office_role"', false);
        $this->patchJson($update, ['name' => 'ชื่อใหม่', 'email' => $admin->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patch($update, $profile + ['back_office_role' => 'shop'])->assertRedirect($edit);
        $employee->refresh();

        $this->assertSame(BackOfficeRole::Shop, $employee->back_office_role);
        $this->assertSame($profile['email'], $employee->email);
        $this->assertNull($employee->email_verified_at);
    }

    public function test_admin_cannot_suspend_or_change_their_own_role_even_when_other_admins_exist(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $other = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $this->actingAs($admin);
        $update = route('back-office.accounts.update', $admin);
        $suspend = route('back-office.accounts.suspend', $admin);

        $this->patchJson($suspend)->assertUnprocessable()
            ->assertJsonPath('errors.suspend.0', 'ไม่สามารถระงับบัญชีที่กำลังใช้งาน');
        $this->patchJson($update, ['name' => $admin->name, 'email' => $admin->email, 'back_office_role' => 'shop'])
            ->assertUnprocessable()->assertJsonValidationErrors('back_office_role');

        $this->patch(route('back-office.accounts.suspend', $other))
            ->assertRedirect(route('back-office.accounts.edit', $other));
        $this->patchJson($suspend)->assertUnprocessable()
            ->assertJsonPath('errors.suspend.0', 'ระบบต้องมีผู้ดูแลที่ใช้งานได้อย่างน้อยหนึ่งบัญชี');
        $this->patchJson($update, ['name' => $admin->name, 'email' => $admin->email, 'back_office_role' => 'employee'])
            ->assertUnprocessable()->assertJsonPath('errors.back_office_role.0', 'ระบบต้องมีผู้ดูแลที่ใช้งานได้อย่างน้อยหนึ่งบัญชี');

        $this->assertFalse($admin->fresh()->isBackOfficeSuspended());
        $this->assertSame(BackOfficeRole::Admin, $admin->fresh()->back_office_role);
    }

    #[DataProvider('loginRoles')]
    public function test_suspended_accounts_cannot_sign_in_with_the_correct_password(BackOfficeRole $role): void
    {
        $user = User::factory()->create(['back_office_role' => $role, 'back_office_suspended_at' => now()]);

        $this->post(route($role->loginRoute().'.store'), [
            'email' => $user->email,
            'password' => 'password',
            'role' => $role->value,
            'remember' => '1',
        ])->assertRedirect(route($role->loginRoute()))->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public static function loginRoles(): array
    {
        return array_map(fn (BackOfficeRole $role) => [$role], BackOfficeRole::cases());
    }

    public function test_suspension_preserves_account_and_revokes_database_sessions_and_remember_me(): void
    {
        config(['session.driver' => 'database']);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $dashboard = route('back-office.employee');
        $login = $this->post(route('employee.login.store'), [
            'email' => $employee->email, 'password' => 'password', 'remember' => '1',
        ])->assertRedirect($dashboard);
        $sessionName = config('session.cookie');
        $rememberName = Auth::guard('web')->getRecallerName();
        $sessionCookie = $login->getCookie($sessionName, false)->getValue();
        $sessionId = $login->getCookie($sessionName)->getValue();
        $rememberCookie = $login->getCookie($rememberName, false)->getValue();
        $originalRememberToken = $employee->fresh()->getRememberToken();

        $this->assertDatabaseHas('sessions', ['id' => $sessionId, 'user_id' => $employee->id]);
        $this->forgetBrowserSession();
        $this->call('GET', $dashboard, [], [$sessionName => $sessionCookie])->assertOk();

        $this->forgetBrowserSession();
        $this->actingAs($shop)->patch(route('back-office.accounts.suspend', $employee))
            ->assertRedirect(route('back-office.accounts.edit', $employee));
        $employee->refresh();
        $suspendedAt = $employee->back_office_suspended_at;

        $this->assertNotNull($suspendedAt);
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'email' => $employee->email, 'back_office_role' => 'employee']);
        $this->assertDatabaseMissing('sessions', ['user_id' => $employee->id]);
        $this->assertNotSame($originalRememberToken, $employee->getRememberToken());

        $this->travel(1)->minute();
        $this->patch(route('back-office.accounts.suspend', $employee))->assertRedirect();
        $this->assertTrue($employee->fresh()->back_office_suspended_at->equalTo($suspendedAt));

        $this->forgetBrowserSession();
        $this->call('GET', $dashboard, [], [$sessionName => $sessionCookie])->assertRedirect(route('employee.login'));
        $this->assertGuest();

        $this->forgetBrowserSession();
        $this->call('GET', $dashboard, [], [$rememberName => $rememberCookie])->assertRedirect(route('employee.login'));
        $this->assertGuest();
    }

    public function test_existing_session_is_rejected_even_when_the_session_record_still_exists(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $dashboard = route('back-office.shop');
        $login = $this->post(route('login.store'), [
            'email' => $shop->email, 'password' => 'password', 'role' => 'shop',
        ])->assertRedirect($dashboard);
        $sessionName = config('session.cookie');
        $cookie = $login->getCookie($sessionName, false)->getValue();

        $this->forgetBrowserSession();
        $this->call('GET', $dashboard, [], [$sessionName => $cookie])->assertOk();
        $shop->forceFill(['back_office_suspended_at' => now()])->save();

        $this->forgetBrowserSession();
        $this->call('GET', $dashboard, [], [$sessionName => $cookie])->assertRedirect(route('login'))
            ->assertSessionMissing(Auth::guard('web')->getName());
        $this->assertGuest();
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
