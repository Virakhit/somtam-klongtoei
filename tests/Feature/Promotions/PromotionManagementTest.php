<?php

namespace Tests\Feature\Promotions;

use App\Enums\BackOfficeRole;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PromotionManagementTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('managerRoles')]
    public function test_managers_can_create_edit_enable_and_disable_a_promotion(BackOfficeRole $role): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => $role]));
        $index = route('back-office.promotions.index');
        $this->assertSame(url('/back-office/promotions'), $index);
        $this->get($index)->assertOk()->assertSee('ไม่มีโปรโมชัน');
        $this->get(route('back-office.promotions.create'))->assertOk()->assertSee('สร้างโปรโมชัน');

        $this->post(route('back-office.promotions.store'), $this->formData() + ['is_active' => '1'])
            ->assertRedirect($index);

        $promotion = Promotion::query()->sole();
        $this->assertFalse($promotion->is_active);
        $this->assertSame(12550, $promotion->minimum_subtotal_satang);
        $this->assertSame(2005, $promotion->discount_value);
        $this->assertSame('2026-11-23 03:30:00', $promotion->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-23 10:45:00', $promotion->ends_at->format('Y-m-d H:i:s'));
        $this->get($index)->assertOk()->assertSee($promotion->name)->assertSee('23/11/2026 10:30');

        $this->get(route('back-office.promotions.edit', $promotion))->assertOk()
            ->assertSee('value="2026-11-23T10:30"', false);

        $status = route('back-office.promotions.status', $promotion);
        $this->from($index)->patch($status, ['is_active' => '1'])->assertRedirect($index);
        $this->assertTrue($promotion->refresh()->is_active);

        $this->put(route('back-office.promotions.update', $promotion), array_replace($this->formData(), [
            'name' => 'โปรใหม่',
            'discount_type' => 'percent',
            'discount_value' => '12.57',
            'is_active' => '0',
        ]))->assertRedirect($index);
        $this->assertDatabaseHas('promotions', [
            'id' => $promotion->id,
            'name' => 'โปรใหม่',
            'discount_type' => 'percent',
            'discount_value' => 1257,
            'is_active' => true,
        ]);

        $this->from($index)->patch($status, ['is_active' => '0'])->assertRedirect($index);
        $this->assertFalse($promotion->refresh()->is_active);
    }

    public static function managerRoles(): array
    {
        return [
            'shop' => [BackOfficeRole::Shop],
            'admin' => [BackOfficeRole::Admin],
        ];
    }

    public function test_guests_and_employees_cannot_access_management_endpoints(): void
    {
        $promotion = new Promotion([
            'name' => 'โปรที่บันทึกไว้',
            'starts_at' => '2026-11-23 03:30:00',
            'ends_at' => '2026-11-23 10:45:00',
            'minimum_subtotal_satang' => 0,
            'discount_type' => 'fixed',
            'discount_value' => 100,
        ]);
        $promotion->save();

        $requests = [
            ['GET', 'index', []],
            ['GET', 'create', []],
            ['POST', 'store', []],
            ['GET', 'edit', $promotion],
            ['PUT', 'update', $promotion],
            ['PATCH', 'status', $promotion],
        ];

        foreach ($requests as [$method, $name, $record]) {
            $this->call($method, route('back-office.promotions.'.$name, $record))
                ->assertRedirect(route('login'));
        }

        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]));

        foreach ($requests as [$method, $name, $record]) {
            $this->call($method, route('back-office.promotions.'.$name, $record))->assertForbidden();
        }

        $this->assertDatabaseCount('promotions', 1);
        $this->assertFalse($promotion->refresh()->is_active);
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_conditions_are_rejected(string $field, mixed $value): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $create = route('back-office.promotions.create');
        $form = array_replace($this->formData(), ['discount_type' => 'percent', $field => $value]);

        $this->from($create)->post(route('back-office.promotions.store'), $form)
            ->assertRedirect($create)->assertSessionHasErrors($field);
        $this->get($create)->assertOk();
        $this->assertDatabaseCount('promotions', 0);
    }

    public static function invalidInputs(): array
    {
        return [
            'end equals start' => ['ends_at', '2026-11-23T10:30'],
            'end before start' => ['ends_at', '2026-11-23T10:29'],
            'invalid calendar date' => ['starts_at', '2026-02-30T10:30'],
            'negative minimum' => ['minimum_subtotal', '-0.01'],
            'sub-satang minimum' => ['minimum_subtotal', '12.005'],
            'unknown type' => ['discount_type', 'other'],
            'zero discount' => ['discount_value', '0'],
            'percent above 100' => ['discount_value', '100.01'],
            'malformed discount' => ['discount_value', ['5']],
        ];
    }

    private function formData(): array
    {
        return [
            'name' => 'ส่วนลดมื้อกลางวัน',
            'starts_at' => '2026-11-23T10:30',
            'ends_at' => '2026-11-23T17:45',
            'minimum_subtotal' => '125.50',
            'discount_type' => 'fixed',
            'discount_value' => '20.05',
        ];
    }
}
