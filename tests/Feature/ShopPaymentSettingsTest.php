<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\PromotionDiscountType;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\ShopPaymentSetting;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\ShopPaymentQr;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class ShopPaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const BANK = [
        'bank_name' => 'ธนาคารทดสอบ',
        'account_holder' => 'ชื่อผู้รับสมมติ',
        'account_number' => '0012345678',
    ];

    public function test_only_shop_and_admin_can_manage_payment_settings(): void
    {
        $page = route('back-office.settings.index');
        $legacy = route('back-office.settings.payments.index');
        $qr = route('back-office.settings.payments.qr.update');
        $bank = route('back-office.settings.payments.bank.update');

        $this->get($page)->assertRedirect(route('login'));
        $this->get($legacy)->assertRedirect(route('login'));
        $this->put($qr)->assertRedirect(route('login'));
        $this->delete($qr)->assertRedirect(route('login'));
        $this->put($bank, self::BANK)->assertRedirect(route('login'));

        foreach ([BackOfficeRole::Employee, null] as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get($page)->assertForbidden();
            $this->get($legacy)->assertForbidden();
            $this->put($qr)->assertForbidden();
            $this->delete($qr)->assertForbidden();
            $this->put($bank, self::BANK)->assertForbidden();
        }

        foreach ([BackOfficeRole::Shop, BackOfficeRole::Admin] as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get($legacy)->assertRedirect($page.'#shop-payments');
            $this->get($page)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
                ->assertSee('id="shop-settings-profile"', false)
                ->assertSee('id="shop-payments"', false)
                ->assertSee('id="shop-pay-qr"', false)
                ->assertSee('id="shop-pay-bank"', false);
        }
    }

    public function test_staff_checkout_keeps_transfer_configurations_and_customer_history_hides_them(): void
    {
        Storage::fake('local');
        config(['payments.qr_image_path' => null]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $round = $this->roundWithOrder();
        $paymentUrl = route('back-office.payments.index', ['session' => $round->id]);
        $historyUrl = route('ordering.orders.index', $round->qr_token);
        $qr = route('back-office.settings.payments.qr.update');
        $bank = route('back-office.settings.payments.bank.update');
        $settingsPage = route('back-office.settings.index');

        $this->actingAs($shop)->get($paymentUrl)->assertOk()->assertSee('ร้านยังไม่ได้ตั้ง QR ชำระเงิน')
            ->assertDontSee('โอนเข้าบัญชีธนาคาร');

        $this->actingAs($shop)->post($qr, ['_method' => 'PUT', 'qr_image' => $this->image()])
            ->assertRedirect($settingsPage.'#shop-pay-qr')->assertSessionHas('shop_qr_status');
        $stored = ShopPaymentSetting::current()->qr_image_path;
        $imageUrl = app(ShopPaymentQr::class)->url();
        Storage::disk('local')->assertExists($stored);
        $this->get($paymentUrl)->assertOk()->assertSee('src="'.$imageUrl.'"', false)
            ->assertDontSee('โอนเข้าบัญชีธนาคาร');
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->app['auth']->forgetGuards();
        $this->get($imageUrl)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($imageUrl)->assertForbidden();
        $this->actingAs($shop);

        $this->put($bank, ['bank_name' => self::BANK['bank_name']])
            ->assertRedirect($settingsPage.'#shop-pay-bank')
            ->assertSessionHasErrors(['account_holder', 'account_number'], null, 'shopBank');
        $this->put($bank, self::BANK)->assertRedirect($settingsPage.'#shop-pay-bank')->assertSessionHas('shop_bank_status');
        $this->assertSame('0012345678', ShopPaymentSetting::current()->account_number);
        $this->assertSame($stored, ShopPaymentSetting::current()->qr_image_path);
        $this->get($paymentUrl)->assertOk()->assertSee($imageUrl)->assertSee('0012345678');
        $this->get($historyUrl)->assertOk()->assertDontSee($imageUrl)->assertDontSee('0012345678');
        $this->get(route('ordering.orders.create', $round->qr_token))->assertOk()->assertDontSee($imageUrl)->assertDontSee('0012345678');
        $this->get(route('back-office.payments.index', ['session' => $round->id, 'method' => 'cash']))
            ->assertOk()->assertDontSee('0012345678');

        $this->delete($qr)->assertRedirect($settingsPage.'#shop-pay-qr');
        $this->get($imageUrl)->assertNotFound();
        $this->get($paymentUrl)->assertOk()->assertSee('โอนเข้าบัญชีธนาคาร')->assertSee('0012345678')
            ->assertDontSee('ร้านยังไม่ได้ตั้ง QR ชำระเงิน')->assertDontSee($imageUrl);

        $emptyRound = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะว่าง']));
        $this->get(route('ordering.orders.index', $emptyRound->qr_token))->assertOk()->assertDontSee('0012345678');
        $this->get(route('ordering.payments.show', str_repeat('f', 64)))->assertNotFound()->assertDontSee('0012345678');

        $discount = new Promotion([
            'name' => 'ลดเต็มยอด',
            'discount_type' => PromotionDiscountType::Fixed,
            'discount_value' => 7900,
            'minimum_subtotal_satang' => 0,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);
        $discount->is_active = true;
        $discount->save();
        $checkout = app(CheckoutService::class);
        $checkout->selectPromotion($round, $discount->id);
        $this->get($paymentUrl)->assertOk()->assertSee('ยอดสุทธิ 0.00 บาท')->assertDontSee('0012345678');
        $checkout->selectPromotion($round, null);

        $this->put($bank, array_fill_keys(array_keys(self::BANK), ''))->assertRedirect($settingsPage.'#shop-pay-bank');
        $this->get($paymentUrl)->assertOk()->assertSee('ร้านยังไม่ได้ตั้ง QR ชำระเงิน')->assertDontSee('0012345678');
    }

    public function test_pickup_checkout_uses_shop_transfer_settings_and_the_adjusted_amount(): void
    {
        Storage::fake('local');
        config(['payments.qr_image_path' => null]);
        $menu = MenuItem::create(['name' => 'ส้มตำกลับบ้าน', 'price_satang' => 7900, 'is_available' => true]);
        $ticket = $this->postJson(route('takeaway.store'), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated()->json();
        $pickup = Order::findOrFail($ticket['id']);
        $pickupUrl = route('back-office.pickups.show', $pickup);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($employee);
        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson(route('back-office.orders.update', $pickup), ['status' => $status])->assertOk();
        }

        $this->get($pickupUrl)->assertOk()->assertSee('ร้านยังไม่ได้ตั้งค่า QR หรือบัญชีรับโอน')->assertSee('เงินสด');
        $this->actingAs($shop)->post(route('back-office.settings.payments.qr.update'), ['_method' => 'PUT', 'qr_image' => $this->image()])
            ->assertSessionHas('shop_qr_status');
        $imageUrl = app(ShopPaymentQr::class)->url();
        $this->put(route('back-office.settings.payments.bank.update'), self::BANK)->assertSessionHas('shop_bank_status');
        $this->actingAs($employee)->get($pickupUrl)->assertOk()->assertSee('src="'.$imageUrl.'"', false)
            ->assertSeeText('สแกน QR แล้วกรอกยอด 158.00 บาท')->assertSee('แสดง QR และบัญชีรับโอน')
            ->assertSee(self::BANK['bank_name'])->assertSee(self::BANK['account_holder'])->assertSee(self::BANK['account_number']);
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/png');

        $review = $this->post(route('back-office.pickups.cancellations.preview', [$pickup, $pickup->items()->sole()]), [
            'quantity' => 1, 'reason' => 'incomplete',
        ])->assertOk()->viewData('confirmationUrl');
        $this->post($review)->assertRedirect($pickupUrl)->assertSessionHasNoErrors();
        $this->get($pickupUrl)->assertOk()->assertSeeText('สแกน QR แล้วกรอกยอด 79.00 บาท')
            ->assertDontSee('158.00 บาท')->assertDontSee('ร้านยังไม่ได้ตั้งค่า QR หรือบัญชีรับโอน');
        $this->get($ticket['status_url'])->assertOk()->assertSee('79.00 บาท')->assertDontSee($imageUrl)->assertDontSee(self::BANK['account_number']);

        $this->actingAs($shop)->delete(route('back-office.settings.payments.qr.destroy'))->assertSessionHas('shop_qr_status');
        $this->get($pickupUrl)->assertOk()->assertSee('แสดงบัญชีรับโอน')->assertSee(self::BANK['account_number'])
            ->assertDontSee($imageUrl)->assertDontSee('ร้านยังไม่ได้ตั้งค่า QR หรือบัญชีรับโอน');
    }

    public function test_a_rejected_or_failed_replacement_keeps_the_previous_qr_active(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $qr = route('back-office.settings.payments.qr.update');
        $page = route('back-office.settings.index');
        $target = $page.'#shop-pay-qr';
        $round = $this->roundWithOrder();
        $paymentUrl = route('back-office.payments.index', ['session' => $round->id]);
        $this->actingAs($admin)->post($qr, ['_method' => 'PUT', 'qr_image' => $this->image()])->assertRedirect($target);
        $previous = ShopPaymentSetting::current()->qr_image_path;
        $previousUrl = app(ShopPaymentQr::class)->url();

        $this->from($page)->post($qr, [
            '_method' => 'PUT',
            'qr_image' => UploadedFile::fake()->createWithContent('invalid.png', 'not an image'),
        ])->assertRedirect($target)->assertSessionHasErrors('qr_image', null, 'shopQr');
        $this->get($paymentUrl)->assertOk()->assertSee($previousUrl);

        $failedDisk = Mockery::mock($disk)->makePartial();
        $failedDisk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('local', $failedDisk);
        $this->from($page)->post($qr, ['_method' => 'PUT', 'qr_image' => $this->image()])
            ->assertRedirect($target)->assertSessionHasErrors('qr_image', null, 'shopQr');
        $this->assertSame($previous, ShopPaymentSetting::current()->qr_image_path);
        $this->get($previousUrl)->assertOk();
        $disk->assertExists($previous);

        Storage::set('local', $disk);
        $this->post($qr, ['_method' => 'PUT', 'qr_image' => $this->image()])->assertRedirect($target);
        $next = ShopPaymentSetting::current()->qr_image_path;
        $this->assertNotSame($previous, $next);
        $this->get($previousUrl)->assertNotFound();
        $disk->assertMissing($previous);
        $disk->assertExists($next);
        $this->get($paymentUrl)->assertOk()->assertSee(app(ShopPaymentQr::class)->url());
    }

    public function test_legacy_qr_survives_bank_changes_and_explicit_removal_does_not_bring_it_back(): void
    {
        Storage::fake('local');
        $oldPublicPath = public_path();
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'shop-legacy-qr-'.Str::uuid();
        mkdir($directory);
        $file = $directory.DIRECTORY_SEPARATOR.'legacy.png';

        try {
            $image = $this->image();
            copy($image->getPathname(), $file);
            $this->app->usePublicPath($directory);
            config(['payments.qr_image_path' => 'legacy.png']);

            $page = route('back-office.settings.index');
            $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
            $this->actingAs($shop)->get($page)->assertOk()->assertSee('src="/legacy.png"', false);
            $this->put(route('back-office.settings.payments.bank.update'), self::BANK)->assertRedirect($page.'#shop-pay-bank');
            $this->assertSame('/legacy.png', app(ShopPaymentQr::class)->url());
            $this->delete(route('back-office.settings.payments.qr.destroy'))->assertRedirect($page.'#shop-pay-qr');
            $this->assertNull(app(ShopPaymentQr::class)->url());
            $this->assertSame(self::BANK['account_number'], ShopPaymentSetting::current()->account_number);
            $this->assertFileExists($file);
        } finally {
            $this->app->usePublicPath($oldPublicPath);
            if (is_file($file)) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function test_invalid_forms_restore_only_their_own_fields_on_the_shared_page(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $page = route('back-office.settings.index');
        $bank = route('back-office.settings.payments.bank.update');

        $this->actingAs($shop)->put($bank, self::BANK)->assertRedirect($page.'#shop-pay-bank');
        $this->put($page, [
            'name' => 'ชื่อร้านที่กำลังแก้',
            'phone' => 'invalid',
            'bank_name' => 'ชื่อธนาคารที่ส่งผิดฟอร์ม',
        ])->assertRedirect($page.'#shop-settings-profile')->assertSessionHasErrors('phone', null, 'shopProfile')
            ->assertSessionHas('_old_input.shopProfile.name', 'ชื่อร้านที่กำลังแก้')
            ->assertSessionMissing('_old_input.shopBank');
        $this->withCookie(config('session.cookie'), session()->getId())->get($page)->assertOk()
            ->assertSee('ชื่อร้านที่กำลังแก้')->assertSee(self::BANK['bank_name'])->assertDontSee('ชื่อธนาคารที่ส่งผิดฟอร์ม');

        $this->put($bank, [
            'bank_name' => 'ชื่อธนาคารที่กำลังแก้',
            'name' => 'ชื่อร้านที่ส่งผิดฟอร์ม',
        ])->assertRedirect($page.'#shop-pay-bank')->assertSessionHasErrors(['account_holder', 'account_number'], null, 'shopBank')
            ->assertSessionHas('_old_input.shopBank.bank_name', 'ชื่อธนาคารที่กำลังแก้')
            ->assertSessionMissing('_old_input.shopProfile');
        $this->get($page)->assertOk()->assertSee('ชื่อธนาคารที่กำลังแก้')->assertDontSee('ชื่อร้านที่ส่งผิดฟอร์ม');
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('shop-qr.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAQAABQABDQottAAAAABJRU5ErkJggg=='));
    }

    private function roundWithOrder(): TableSession
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
        $menu = MenuItem::create(['name' => 'ส้มตำไทย', 'price_satang' => 7900, 'is_available' => true]);
        app(OrderService::class)->placeFromQr($round->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 1]],
        ]);

        return $round;
    }
}
