<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_sign_out_and_sign_back_in_as_a_customer(): void
    {
        $this->get('/')->assertOk()->assertSee(route('customer.login'));
        $this->get('/account')->assertRedirect(route('customer.login'));
        $this->get('/account/login')->assertOk()->assertSee(route('customer.register'));
        $this->get('/account/register')->assertOk()->assertSee('ยืนยันรหัสผ่าน');

        $credentials = ['email' => 'member@example.test', 'password' => 'customer-password'];
        $this->post('/account/register', $credentials + [
            'name' => 'ลูกค้าทดสอบ',
            'password_confirmation' => $credentials['password'],
            'back_office_role' => 'admin',
            'must_change_password' => true,
        ])->assertRedirect(route('customer.profile'));

        $member = User::sole();
        $this->assertNull($member->back_office_role);
        $this->assertFalse($member->must_change_password);
        $this->assertTrue(Hash::check($credentials['password'], $member->password));
        $this->assertAuthenticatedAs($member);
        $this->get('/account')->assertOk()->assertSee($member->email)->assertSee(route('customer.logout'));
        $this->get('/account/register')->assertRedirect(route('customer.profile'));
        $this->post('/account/logout')->assertRedirect(route('customer.login'));
        $this->assertGuest();
        $this->get('/account')->assertRedirect(route('customer.login'));

        $this->post('/account/login', ['password' => 'invalid'] + $credentials)->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertNull(session()->getOldInput('password'));
        $this->post('/account/login', $credentials)->assertRedirect(route('customer.profile'));
        $this->assertAuthenticatedAs($member);

        foreach (['dashboard', 'back-office.employee', 'back-office.accounts.index', 'back-office.password.change'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->put(route('back-office.password.update'))->assertForbidden();
        $this->assertTrue(Hash::check($credentials['password'], $member->fresh()->password));
    }

    public function test_registration_and_login_start_new_guest_order_histories_on_a_shared_browser(): void
    {
        $credentials = ['email' => 'member@example.test', 'password' => 'customer-password'];
        $this->withSession(['qr_order_owner_secret' => bin2hex(random_bytes(32))])
            ->post('/account/register', $credentials + [
                'name' => 'ลูกค้าทดสอบ',
                'password_confirmation' => $credentials['password'],
            ])->assertRedirect(route('customer.profile'))->assertSessionMissing('qr_order_owner_secret');

        $this->post('/account/logout')->assertRedirect(route('customer.login'));
        $this->withSession(['qr_order_owner_secret' => bin2hex(random_bytes(32))])
            ->post('/account/login', $credentials)->assertRedirect(route('customer.profile'))
            ->assertSessionMissing('qr_order_owner_secret');
    }

    public function test_member_can_sign_in_with_different_email_casing(): void
    {
        $member = User::factory()->create(['email' => 'élodie@example.test']);

        foreach (['ÉLODIE@EXAMPLE.TEST', 'Élodie@Example.Test'] as $email) {
            $this->post('/account/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect(route('customer.profile'));
            $this->assertAuthenticatedAs($member);
            $this->post('/account/logout')->assertRedirect(route('customer.login'));
        }
    }

    public function test_existing_emails_that_differ_only_in_case_require_an_exact_match(): void
    {
        User::factory()->create(['email' => 'member@example.test']);
        $member = User::factory()->create(['email' => 'Member@example.test']);

        $this->post('/account/login', ['email' => 'MEMBER@EXAMPLE.TEST', 'password' => 'password'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post('/account/login', ['email' => 'Member@example.test', 'password' => 'password'])
            ->assertRedirect(route('customer.profile'));
        $this->assertAuthenticatedAs($member);
    }

    public function test_registration_rejects_an_email_that_only_differs_in_case_from_an_existing_account(): void
    {
        $existing = User::factory()->create(['email' => 'Member@example.test']);

        $this->from('/account/register')->post('/account/register', [
            'name' => 'บัญชีซ้ำ',
            'email' => 'member@EXAMPLE.test',
            'password' => 'customer-password',
            'password_confirmation' => 'customer-password',
        ])->assertRedirect('/account/register')->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Member@example.test', $existing->fresh()->email);

        $this->post('/account/login', ['email' => 'Member@example.test', 'password' => 'password'])
            ->assertRedirect(route('customer.profile'));
        $this->assertAuthenticatedAs($existing);
    }

    public function test_database_rejects_case_variant_duplicate_even_when_the_application_check_is_bypassed(): void
    {
        $first = User::factory()->create(['email' => 'Race@example.test']);
        $first->forceFill(['email_normalized' => User::normalizeEmail($first->email)])->save();

        $second = new User(['name' => 'บัญชีที่สอง', 'email' => 'race@example.test', 'password' => 'password']);
        $second->email_normalized = User::normalizeEmail($second->email);

        $this->expectException(UniqueConstraintViolationException::class);
        $second->save();
    }

    public function test_legacy_account_with_a_duplicate_cased_email_can_still_update_its_name(): void
    {
        $legacy = User::factory()->create(['email' => 'Member@example.test']);
        User::factory()->create(['email' => 'member@example.test']);

        $this->actingAs($legacy)->patch('/account', [
            'name' => 'ชื่อที่แก้แล้ว',
            'email' => 'Member@example.test',
        ])->assertRedirect(route('customer.profile'))->assertSessionHasNoErrors();

        $legacy->refresh();
        $this->assertSame('ชื่อที่แก้แล้ว', $legacy->name);
        $this->assertSame('Member@example.test', $legacy->email);
    }

    public function test_only_the_signed_in_member_profile_can_be_updated(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $oldPassword = $member->password;
        $this->actingAs($member)->get('/account')->assertOk()->assertDontSee($other->email);
        $this->patch('/account', [
            'id' => $other->id,
            'user_id' => $other->id,
            'name' => 'ชื่อใหม่',
            'email' => 'updated@example.test',
            'back_office_role' => 'employee',
            'password' => 'another-password',
        ])->assertRedirect(route('customer.profile'))->assertSessionHas('status');
        $member->refresh();
        $this->assertSame('ชื่อใหม่', $member->name);
        $this->assertSame('updated@example.test', $member->email);
        $this->assertNull($member->email_verified_at);
        $this->assertNull($member->back_office_role);
        $this->assertSame($oldPassword, $member->password);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => $other->name, 'email' => $other->email]);
        $this->patch('/account', ['name' => 'ชื่อใหม่', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->assertSame('updated@example.test', $member->fresh()->email);
        $this->post('/account/logout');
        $this->post('/account/login', ['email' => 'updated@example.test', 'password' => 'password'])
            ->assertRedirect(route('customer.profile'));
        $this->assertAuthenticatedAs($member);
    }

    public function test_staff_credentials_cannot_open_a_customer_session_or_update_a_customer_profile(): void
    {
        foreach (BackOfficeRole::cases() as $role) {
            $staff = User::factory()->create(['back_office_role' => $role, 'must_change_password' => true]);
            $this->post('/account/login', ['email' => $staff->email, 'password' => 'password'])
                ->assertSessionHasErrors('login');
            $this->assertGuest();
        }
        $this->actingAs($staff)->get('/account')->assertForbidden();
        $this->patch('/account', ['name' => 'ลูกค้า', 'email' => 'staff@example.test'])->assertForbidden();
        $this->post('/account/logout')->assertForbidden();
        $this->assertAuthenticatedAs($staff);
        $this->get(route('back-office.employee'))->assertRedirect(route('back-office.password.change'));
    }

    public function test_login_throttle_is_scoped_to_the_member_on_shared_wifi(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/account/login', ['email' => $member->email, 'password' => 'incorrect'])
                ->assertSessionHasErrors('login');
        }

        $this->post('/account/login', ['email' => $member->email, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->post('/account/login', ['email' => $other->email, 'password' => 'password'])->assertRedirect(route('customer.profile'));
        $this->assertAuthenticatedAs($other);
    }

    public function test_invalid_registration_cannot_replace_an_existing_account(): void
    {
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $response = $this->from('/account/register')->post('/account/register', [
            'name' => 'ลูกค้า',
            'email' => $staff->email,
            'password' => 'customer-password',
            'password_confirmation' => 'wrong-password',
        ])->assertRedirect('/account/register')->assertSessionHasErrors(['email', 'password']);
        $cookie = $response->getCookie(config('session.cookie'));
        $this->withCookie($cookie->getName(), $cookie->getValue())->get('/account/register')
            ->assertOk()->assertSee('อีเมลนี้มีบัญชีอื่นใช้งานอยู่');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($staff->password, $staff->fresh()->password);
    }
}
