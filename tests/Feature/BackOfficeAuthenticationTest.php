<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackOfficeAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/back-office', '/back-office/shop', '/back-office/admin'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }

        $this->get(route('back-office.employee'))->assertRedirect(route('employee.login'));
    }

    #[DataProvider('roles')]
    public function test_users_sign_in_with_the_role_on_their_account(BackOfficeRole $role, BackOfficeRole $otherRole): void
    {
        $user = User::factory()->create(['back_office_role' => $role, 'email' => 'BackOffice@example.test']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertNull(session()->getOldInput('password'));

        $this->post(route('login.store'), [
            'email' => 'BACKOFFICE@EXAMPLE.TEST',
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route($role->dashboardRoute()))
            ->assertCookie(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);

        $this->get(route($role->dashboardRoute()))->assertOk()->assertSee($user->name);
        $this->get(route($otherRole->dashboardRoute()))->assertForbidden();
        $this->get(route('login'))->assertRedirect(route('dashboard'));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route($role->dashboardRoute()))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'role' => $otherRole->value,
        ])->assertRedirect(route($role->dashboardRoute()));
        $this->assertAuthenticatedAs($user);
        $this->get(route($otherRole->dashboardRoute()))->assertForbidden();
    }

    public static function roles(): array
    {
        return [
            [BackOfficeRole::Shop, BackOfficeRole::Admin],
            [BackOfficeRole::Admin, BackOfficeRole::Shop],
        ];
    }

    public function test_employee_sign_in_uses_its_own_page_and_enforces_the_employee_role(): void
    {
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);

        foreach (['/', route('login')] as $path) {
            $this->get($path)->assertOk()->assertSee(route('employee.login'))->assertDontSee('name="role"', false);
        }
        $this->get(route('employee.login'))->assertOk()
            ->assertSee(route('login'))->assertDontSee('name="role"', false);

        $this->post(route('employee.login.store'), [])->assertRedirect(route('employee.login'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('login');

        $this->post(route('employee.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('employee.login'))->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post(route('employee.login.store'), [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertRedirect(route('back-office.employee'));
        $this->assertAuthenticatedAs($employee);

        $this->get(route('back-office.employee'))->assertOk()->assertSee($employee->name);
        $this->get(route('back-office.shop'))->assertForbidden();
        $this->get(route('back-office.admin'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('employee.login'));
        $this->assertGuest();
    }

    public function test_existing_users_without_a_role_cannot_sign_in(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_shop_dashboard_changes_period_and_keeps_account_data_private(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);

        $this->actingAs($shop)->get(route('back-office.shop'))
            ->assertOk()->assertSee('ภาพรวมวันนี้')->assertSee('฿0.00')->assertSee('0 รายการ')
            ->assertSee('ยังไม่มีโต๊ะ')->assertSee('ไม่มีอาหารค้างในคิว')->assertSee('ยังไม่มีรีวิว')
            ->assertSee('ไม่มีรายการเมนูในช่วงวันที่เลือก')->assertDontSee('ข้อมูลตัวอย่าง')->assertDontSee($admin->email);

        $this->get(route('back-office.shop', ['period' => 'yesterday']))
            ->assertOk()->assertSee('ภาพรวมเมื่อวาน')->assertSee('฿0.00')->assertSee('ยังไม่มีออเดอร์ในช่วงเวลานี้');
    }

    public function test_shop_dashboard_shortcuts_link_to_the_modules_for_the_selected_day(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $yesterday = now('Asia/Bangkok')->subDay()->toDateString();
        $report = route('back-office.reports.index', ['from' => $yesterday, 'to' => $yesterday]);

        $this->actingAs($shop)->get(route('back-office.shop', ['period' => 'yesterday']))->assertOk()
            ->assertSee('href="'.route('back-office.tables.index').'"', false)
            ->assertSee('href="'.route('back-office.orders.index').'"', false)
            ->assertSee('href="'.e($report).'"', false)
            ->assertSee('href="'.e($report).'#reports-popular"', false)
            ->assertSee('href="'.route('back-office.reviews.index').'"', false);
    }

    public function test_admin_dashboard_counts_and_filters_only_back_office_accounts(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $customer = User::factory()->create();

        $this->actingAs($admin)->get(route('back-office.admin'))
            ->assertOk()->assertSee($shop->email)->assertSee($employee->email)->assertDontSee($customer->email)
            ->assertViewHas('counts', fn ($counts) => $counts->sum() === 3 && $counts->get('shop') === 1);

        $this->get(route('back-office.admin', ['account' => 'employee']))
            ->assertOk()->assertSee($employee->email)->assertDontSee($shop->email)->assertDontSee($customer->email);
    }

    public function test_repeated_failures_are_rate_limited(): void
    {
        $user = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'incorrect',
            ])->assertSessionHasErrors('login');
        }

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('back-office.admin'));
    }

    public function test_console_creates_an_account_with_a_hashed_password(): void
    {
        $this->artisan('back-office:create-user', ['role' => 'admin'])
            ->expectsQuestion('Name', 'Back Office Admin')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (at least 12 characters, up to 72 bytes)', 'a-long-password')
            ->expectsQuestion('Confirm password', 'a-long-password')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame(BackOfficeRole::Admin, $user->back_office_role);
        $this->assertTrue(Hash::check('a-long-password', $user->password));
    }

    public function test_temporary_password_must_be_changed_before_using_the_back_office(): void
    {
        $temporaryPassword = 'testpass';
        $newPassword = 'my-new-long-password';
        $this->artisan('back-office:create-user', ['role' => 'admin', '--temporary-password' => true])
            ->expectsQuestion('Name', 'New Admin')
            ->expectsQuestion('Email', 'new-admin@example.test')
            ->expectsQuestion('Temporary password (at least 8 characters, up to 72 bytes)', $temporaryPassword)
            ->expectsQuestion('Confirm password', $temporaryPassword)
            ->assertSuccessful();

        $user = User::where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $changeUrl = route('back-office.password.change');

        $this->get($changeUrl)->assertRedirect(route('login'));

        $credentials = ['email' => $user->email, 'password' => $temporaryPassword];
        $this->post(route('login.store'), $credentials + ['remember' => '1'])
            ->assertRedirect($changeUrl)
            ->assertCookieMissing(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $previousSessionHash = session('password_hash_web');

        $this->get($changeUrl)->assertOk()->assertSee('ตั้งรหัสผ่านใหม่');
        $this->get(route('back-office.admin'))->assertRedirect($changeUrl);
        $this->get(route('back-office.accounts.index'))->assertRedirect($changeUrl);
        $this->patchJson(route('back-office.accounts.update', $user), [])->assertForbidden();

        $this->from($changeUrl)->put(route('back-office.password.update'), [
            'password' => $newPassword,
            'password_confirmation' => 'mismatch',
        ])->assertRedirect($changeUrl)->assertSessionHasErrors('password');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertTrue($user->fresh()->must_change_password);

        $this->put(route('back-office.password.update'), [
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('back-office.admin'));

        $this->get(route('back-office.admin'))->assertOk();
        $this->get($changeUrl)->assertRedirect(route('dashboard'));
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));

        $this->withSession(['password_hash_web' => $previousSessionHash])
            ->get(route('back-office.admin'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), $credentials)
            ->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->post(route('login.store'), array_replace($credentials, ['password' => $newPassword]))
            ->assertRedirect(route('back-office.admin'));
    }
}
