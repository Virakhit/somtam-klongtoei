<?php

namespace Tests\Feature\Promotions;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\Promotion;
use App\Models\Table;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PromotionCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_selection_is_scoped_to_the_round_and_confirmation_preserves_amounts(): void
    {
        $sessions = app(TableSessionService::class);
        $first = $sessions->open(Table::query()->create(['name' => 'โต๊ะ 1']));
        $second = $sessions->open(Table::query()->create(['name' => 'โต๊ะ 2']));

        foreach ([[$first, 20000], [$second, 10000]] as [$session, $subtotal]) {
            $menu = MenuItem::create(['name' => 'เมนูทดสอบโต๊ะ '.$session->id, 'price_satang' => $subtotal]);
            // Leave the checkout client's browser separate from the guests who ordered.
            app(OrderService::class)->placeForStaff($session, User::factory()->create(['back_office_role' => BackOfficeRole::Employee]), [
                'request_id' => (string) Str::uuid(),
                'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
            ]);
        }

        $at = CarbonImmutable::now('UTC');
        $fixed = $this->promotion($at, 'ลด 10 บาท', 'fixed', 1000);
        $percent = $this->promotion($at, 'ลด 15%', 'percent', 1500);
        $show = route('ordering.orders.index', $first->qr_token);
        $select = route('ordering.orders.promotion', $first->qr_token);
        $otherShow = route('ordering.orders.index', $second->qr_token);

        $this->get($show)->assertOk()->assertSee($fixed->name)->assertSee($percent->name)
            ->assertSee('ยอดสั่งขั้นต่ำ 150.00 บาท')->assertSee('ลด 15.00%')->assertDontSee('฿200.00');
        $this->get($otherShow)->assertOk()->assertDontSee($fixed->name)->assertDontSee($percent->name);
        $this->post(route('ordering.orders.promotion', $second->qr_token), [
            'promotion_id' => $percent->id,
            'table_session_id' => $first->id,
            'subtotal_satang' => 20000,
        ])->assertRedirect($otherShow)->assertSessionHasErrors('promotion_id');
        $this->assertDatabaseCount('payment_checkout_promotions', 0);

        $this->post($select, ['promotion_id' => $fixed->id])->assertRedirect($show)
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get($show)->assertOk()->assertViewHas('selectedPromotionId', $fixed->id)->assertSee('ส่วนลด 10.00 บาท');
        $this->post($select, ['promotion_id' => $percent->id, 'discount_satang' => 20000])->assertRedirect($show);
        $this->get($show)->assertOk()->assertViewHas('selectedPromotionId', $percent->id)->assertSee('ส่วนลด 30.00 บาท');
        $this->post($select, ['promotion_id' => ''])->assertRedirect($show);
        $this->assertDatabaseCount('payment_checkout_promotions', 0);
        $this->get($show)->assertOk()->assertViewHas('selectedPromotionId', null);
        $this->post(route('ordering.payments.promotion', $first->qr_token), ['promotion_id' => $percent->id])->assertRedirect($show)->assertStatus(303);
        $this->assertDatabaseCount('payment_checkout_promotions', 1);

        $quote = app(CheckoutService::class)->quote($first);
        $this->assertSame($percent->id, $quote->promotionId);
        $this->assertSame(3000, $quote->discountSatang);
        $this->assertSame(17000, $quote->netSatang());

        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($employee)->post(route('back-office.payments.confirm', $first), [
            'quote_version' => $quote->version(),
            'received_baht' => '170.00',
        ])->assertSessionHasNoErrors()->assertSessionHas('payment_status');

        $percent->discount_value = 9900;
        $percent->is_active = false;
        $percent->save();

        $this->assertDatabaseHas('payments', [
            'table_session_id' => $first->id,
            'discount_satang' => 3000,
            'net_satang' => 17000,
            'confirmed_by' => $employee->id,
        ]);
        $this->assertNull($first->refresh()->closed_at);
        $this->assertNull($second->refresh()->closed_at);
        $this->post($select, ['promotion_id' => $fixed->id])->assertConflict();
    }

    private function promotion(CarbonImmutable $at, string $name, string $type, int $value): Promotion
    {
        $promotion = new Promotion([
            'name' => $name,
            'starts_at' => $at->subHour(),
            'ends_at' => $at->addHour(),
            'minimum_subtotal_satang' => 15000,
            'discount_type' => $type,
            'discount_value' => $value,
        ]);
        $promotion->is_active = true;
        $promotion->save();

        return $promotion;
    }
}
