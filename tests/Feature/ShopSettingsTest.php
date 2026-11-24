<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\Table;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_and_admin_can_update_the_same_profile_seen_by_customers(): void
    {
        $url = route('back-office.settings.index');
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะ 01']));
        $customerUrl = route('ordering.orders.create', $round->qr_token);

        $this->get($customerUrl)->assertOk()->assertSee(config('app.name'))->assertDontSee('เวลาเปิดบริการ');
        $this->actingAs($shop)->get($url)->assertOk()->assertSee(config('app.name'));

        $profile = [
            'name' => 'ส้มตำริมคลอง',
            'phone' => '+66 2-123-4567',
            'address' => "ถนนพระราม 4\nคลองเตย กรุงเทพฯ",
            'opening_hours' => 'ทุกวัน 11:00–22:00',
        ];

        $this->put($url, $profile)->assertRedirect($url.'#shop-settings-profile')->assertSessionHas('shop_profile_status');
        $this->get($url)->assertOk()->assertSee($profile['name']);
        $this->assertDatabaseHas('shop_settings', $profile);

        $this->get($customerUrl)->assertOk()
            ->assertSee($profile['name'])->assertSee($profile['address'])
            ->assertSee($profile['opening_hours'])->assertSee('href="tel:+6621234567"', false);
        $this->get(route('ordering.payments.show', $round->qr_token))->assertOk()->assertSee($profile['name']);

        $this->actingAs($admin)->put($url, ['name' => 'ส้มตำคลองเตย', 'phone' => '', 'address' => '', 'opening_hours' => ''])
            ->assertRedirect($url.'#shop-settings-profile');
        $this->assertDatabaseCount('shop_settings', 1);
        $this->get($customerUrl)->assertOk()->assertSee('ส้มตำคลองเตย')->assertDontSee($profile['phone']);
    }

    public function test_guests_employees_and_customers_cannot_edit_settings(): void
    {
        $url = route('back-office.settings.index');

        $this->get($url)->assertRedirect(route('login'));
        $this->put($url, ['name' => 'ชื่อใหม่'])->assertRedirect(route('login'));

        foreach ([BackOfficeRole::Employee, null] as $role) {
            $user = User::factory()->create(['back_office_role' => $role]);
            $this->actingAs($user)->get($url)->assertForbidden();
            $this->put($url, ['name' => 'ชื่อใหม่'])->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]))
            ->get(route('back-office.employee'))->assertOk()->assertDontSee($url);
        $this->assertDatabaseCount('shop_settings', 0);
    }

    public function test_invalid_values_return_to_the_form_without_saving(): void
    {
        $url = route('back-office.settings.index');
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);

        $this->actingAs($admin)->from($url)->put($url, [
            'name' => ' ',
            'phone' => 'abc',
            'address' => ['invalid'],
            'opening_hours' => str_repeat('a', 256),
        ])->assertRedirect($url.'#shop-settings-profile')
            ->assertSessionHasErrors(['name', 'phone', 'address', 'opening_hours'], null, 'shopProfile');

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($url)->assertOk()->assertSee('กรุณากรอกชื่อร้าน');
        $this->assertDatabaseCount('shop_settings', 0);
    }
}
