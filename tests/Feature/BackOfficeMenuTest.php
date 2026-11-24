<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\User;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackOfficeMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_users_without_a_back_office_role_cannot_access_the_menu(): void
    {
        $this->get('/back-office/menu')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('back-office.menu.index'))->assertForbidden();
    }

    public function test_grid_is_rendered_by_default_and_explicit_table_view_survives_pagination_and_status_links(): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]));
        for ($number = 1; $number <= 21; $number++) {
            MenuItem::create(['name' => sprintf('เมนู %02d', $number), 'price_satang' => 6500]);
        }

        $this->get(route('back-office.menu.index'))->assertOk()
            ->assertSee('class="menu-grid"', false)->assertDontSee('class="menu-table"', false)
            ->assertSee('เมนู 01');

        $this->get(route('back-office.menu.index', ['view' => 'table']))->assertOk()
            ->assertSee('class="menu-table"', false)->assertDontSee('class="menu-grid"', false)
            ->assertSee(route('back-office.menu.index', ['view' => 'table', 'status' => 'available']))
            ->assertSee(route('back-office.menu.index', ['view' => 'table', 'page' => 2]));

        $this->get(route('back-office.menu.index', ['page' => 2]))->assertOk()
            ->assertSee('class="menu-grid"', false)->assertSee('เมนู 21');
    }

    public function test_employee_can_read_and_toggle_sale_status_but_cannot_manage_menu_details(): void
    {
        $menu = MenuItem::create(['name' => 'ตำปู', 'price_satang' => 5500]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $index = route('back-office.menu.index');

        $this->actingAs($employee)->get(route('back-office.employee'))->assertOk()->assertSee($index);
        $this->get($index)->assertOk()->assertSee('ตำปู')->assertSee('55.00 บาท')
            ->assertSee('class="menu-item__image" src="'.asset('images/menu-item-placeholder.webp').'"', false)
            ->assertDontSee('id="menu-create-dialog"', false)
            ->assertDontSee(route('back-office.menu.create'))->assertDontSee(route('back-office.menu.edit', $menu));
        $this->get(route('back-office.menu.create'))->assertForbidden();
        $this->post(route('back-office.menu.store'), $this->menuInput())->assertForbidden();
        $this->get(route('back-office.menu.edit', $menu))->assertForbidden();
        $this->put(route('back-office.menu.update', $menu), $this->menuInput())->assertForbidden();
        $this->delete(route('back-office.menu.destroy', $menu))->assertForbidden();

        $availability = route('back-office.menu.availability', $menu);
        $this->from($index)->patch($availability, ['is_available' => 'off'])->assertSessionHasErrors('is_available');
        $this->from($index)->patch($availability, [
            'is_available' => '0',
            'name' => 'ชื่อปลอม',
            'price_satang' => 1,
        ])->assertRedirect($index);
        $this->assertDatabaseHas('menu_items', [
            'id' => $menu->id, 'name' => 'ตำปู', 'price_satang' => 5500, 'is_available' => false,
        ]);
        $this->get(route('back-office.menu.index', ['status' => 'available']))->assertOk()->assertDontSee('ตำปู');
        $this->get(route('back-office.menu.index', ['status' => 'unavailable']))->assertOk()->assertSee('ตำปู');

        $this->from($index)->patch($availability, ['is_available' => '1'])->assertRedirect($index);
        $this->assertTrue($menu->refresh()->is_available);
    }

    #[DataProvider('managerRoles')]
    public function test_managers_can_create_edit_and_archive_a_menu_with_options(BackOfficeRole $role): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => $role]));
        $index = route('back-office.menu.index');
        $this->get(route($role->dashboardRoute()))->assertOk()->assertSee($index);
        $this->get(route('back-office.menu.create'))->assertOk()->assertSee('เพิ่มระดับความเผ็ด');
        $this->post(route('back-office.menu.store'), $this->menuInput())->assertRedirect($index);

        $item = MenuItem::query()->with('options')->sole();
        $addon = $item->options->firstWhere('type', MenuOption::ADDON);
        $this->assertSame(7550, $item->price_satang);
        $this->assertSame(725, $addon->price_delta_satang);
        $this->assertSame(0, $item->options->firstWhere('type', MenuOption::SPICE)->price_delta_satang);
        $this->get(route('back-office.menu.edit', $item))->assertOk()->assertSee('75.50')->assertSee('เพิ่มถั่ว');

        $this->put(route('back-office.menu.update', $item), $this->menuInput([
            'name' => 'ตำไทยไข่เค็ม',
            'price' => '95.9',
            'addons' => [['id' => $addon->id, 'name' => 'เพิ่มถั่วคั่ว', 'price' => '10']],
            'spice_levels' => [],
        ]))->assertRedirect($index);

        $this->assertSame('ตำไทยไข่เค็ม', $item->fresh()->name);
        $this->assertSame(9590, $item->fresh()->price_satang);
        $this->assertSame($addon->id, $item->options()->sole()->id);
        $this->assertSame('เพิ่มถั่วคั่ว', $addon->fresh()->name);

        $archive = route('back-office.menu.index', ['status' => 'archived']);
        $this->delete(route('back-office.menu.destroy', $item))->assertRedirect($archive);
        $this->assertSoftDeleted($item);
        $this->assertDatabaseHas('menu_items', ['id' => $item->id, 'is_available' => false]);
        $this->get($index)->assertOk()->assertDontSee('ตำไทยไข่เค็ม');
        $this->get($archive)->assertOk()->assertSee('ตำไทยไข่เค็ม')->assertDontSee(route('back-office.menu.edit', $item));
    }

    public static function managerRoles(): array
    {
        return [[BackOfficeRole::Shop], [BackOfficeRole::Admin]];
    }

    public function test_create_modal_reopens_with_errors_and_input_after_invalid_submission(): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $index = route('back-office.menu.index', ['status' => 'available']);
        $openDialog = '/<dialog id="menu-create-dialog"[^>]*\sopen\s*>/';
        $page = $this->get($index)->assertOk()->assertSee('data-menu-create-open', false);
        $this->assertDoesNotMatchRegularExpression($openDialog, $page->getContent());

        $response = $this->from($index)->post(route('back-office.menu.store'), $this->menuInput([
            '_menu_modal' => '1',
            'price' => '0',
        ]))->assertRedirect($index)->assertSessionHasErrors('price');

        $cookie = config('session.cookie');
        $page = $this->withCookie($cookie, $response->getCookie($cookie)->getValue())->get($index)
            ->assertOk()->assertSeeInOrder([
                'id="menu-create-dialog"',
                'ราคาขายต้องมากกว่า 0 บาท',
                'value="ตำไทย"',
                'value="เพิ่มถั่ว"',
                'value="เผ็ดน้อย"',
            ], false);
        $this->assertMatchesRegularExpression($openDialog, $page->getContent());
        $this->assertDatabaseCount('menu_items', 0);
    }

    public function test_edit_modal_loads_saved_values_and_reopens_with_only_its_own_input_after_an_error(): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $item = MenuItem::create(['name' => 'ตำปู', 'price_satang' => 5500, 'is_available' => true]);
        $index = route('back-office.menu.index', ['status' => 'available']);
        $update = route('back-office.menu.update', $item);
        $openDialog = '/<dialog id="menu-edit-dialog"[^>]*\sopen\s*>/';

        $page = $this->get($index)->assertOk()->assertSee('data-menu-edit-open="'.$item->id.'"', false);
        $this->assertDoesNotMatchRegularExpression($openDialog, $page->getContent());
        $this->get(route('back-office.menu.edit', ['menuItem' => $item, 'modal' => 1]))
            ->assertOk()->assertSee('value="ตำปู"', false)->assertSee('value="55.00"', false)
            ->assertSee('class="menu-image-preview" src="'.asset('images/menu-item-placeholder.webp').'"', false)
            ->assertDontSee('<html', false);

        $input = $this->menuInput(['_menu_edit' => (string) $item->id, 'price' => '0']);
        $response = $this->from($index)->put($update, $input)->assertRedirect($index)->assertSessionHasErrors('price');

        $cookie = config('session.cookie');
        $page = $this->withCookie($cookie, $response->getCookie($cookie)->getValue())->get($index)
            ->assertOk()
            ->assertSee('id="menu-name" name="name" value=""', false)
            ->assertSeeInOrder([
                'id="menu-edit-dialog"',
                'ราคาขายต้องมากกว่า 0 บาท',
                'id="menu-edit-name" name="name" value="ตำไทย"',
                'value="เพิ่มถั่ว"',
                'value="เผ็ดน้อย"',
            ], false);
        $this->assertMatchesRegularExpression($openDialog, $page->getContent());
        $this->assertSame(5500, $item->refresh()->price_satang);

        $this->from($index)->put($update, array_replace($input, ['price' => '75.50']))->assertRedirect($index);
        $this->assertSame(7550, $item->refresh()->price_satang);
    }

    public function test_menu_image_is_displayed_and_only_replaced_when_an_upload_is_saved(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $index = route('back-office.menu.index');
        $store = route('back-office.menu.store');
        $firstPhoto = public_path('images/som-tam-thai.webp');
        $secondPhoto = public_path('images/somtam-jim-jum-mark.webp');

        $this->from($index)->post($store, $this->menuInput([
            'image' => new UploadedFile($firstPhoto, 'dish.webp', test: true),
        ]))->assertRedirect($index);

        $item = MenuItem::query()->sole();
        $originalPath = $item->image_path;
        $originalUrl = $item->imageUrl();
        $disk->assertExists($originalPath);

        $this->get($index)->assertOk()->assertSee('src="'.$originalUrl.'"', false);
        $this->get(route('back-office.menu.edit', $item))->assertOk()->assertSee('src="'.$originalUrl.'"', false);
        $session = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะรูปเมนู']));
        $this->get(route('back-office.orders.create', $session))->assertOk()->assertSee('src="'.$originalUrl.'"', false);
        $this->get(route('ordering.orders.create', $session->qr_token))->assertOk()->assertSee('src="'.$originalUrl.'"', false);

        $update = route('back-office.menu.update', $item);
        $this->put($update, $this->menuInput())->assertRedirect($index);
        $this->assertSame($originalPath, $item->refresh()->image_path);

        $this->put($update, $this->menuInput([
            'addons' => [['id' => 9999, 'name' => 'เพิ่มถั่ว', 'price' => '7']],
            'image' => new UploadedFile($secondPhoto, 'new.webp', test: true),
        ]))->assertSessionHasErrors('addons.0.id');
        $this->assertSame($originalPath, $item->refresh()->image_path);
        $this->assertSame([$originalPath], $disk->allFiles('menu-images'));

        $this->put($update, $this->menuInput([
            'image' => new UploadedFile($secondPhoto, 'new.webp', test: true),
        ]))->assertRedirect($index);
        $this->assertSame([$item->refresh()->image_path], $disk->allFiles('menu-images'));
        $this->assertNotSame($originalUrl, $item->imageUrl());
        $disk->assertMissing($originalPath);

        $this->app['auth']->forgetGuards();
        $this->get($originalUrl)->assertNotFound();
        $response = $this->get($item->imageUrl())->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('Set-Cookie');
        $this->assertSame(file_get_contents($secondPhoto), $response->streamedContent());
    }

    public function test_menu_image_upload_rejects_invalid_formats_and_oversized_files(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $index = route('back-office.menu.index');
        $store = route('back-office.menu.store');

        foreach ([
            new UploadedFile(base_path('composer.json'), 'dish.png', 'image/png', test: true),
            UploadedFile::fake()->create('oversized.webp', 2049, 'image/webp'),
        ] as $file) {
            $this->from($index)->post($store, $this->menuInput([
                '_menu_modal' => '1',
                'image' => $file,
            ]))->assertRedirect($index)->assertSessionHasErrors('image');
        }

        $this->assertSame([], $disk->allFiles('menu-images'));
        $this->assertDatabaseCount('menu_items', 0);
    }

    public function test_menu_validation_rejects_invalid_prices_duplicate_options_and_foreign_option_ids(): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $create = route('back-office.menu.create');
        $store = route('back-office.menu.store');
        $response = $this->from($create)->post($store, $this->menuInput([
            'name' => '', 'price' => '-0.01',
            'addons' => [['name' => 'ถั่ว', 'price' => '1.999']],
            'spice_levels' => [['name' => 'เผ็ด', 'price' => '0'], ['name' => 'เผ็ด', 'price' => '0']],
        ]))->assertRedirect($create)->assertSessionHasErrors(['name', 'price', 'addons.0.price', 'spice_levels.1.name']);
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->get($create)->assertOk()->assertSee('ตรวจสอบข้อมูลก่อนบันทึก');
        $this->from($create)->post($store, $this->menuInput(['price' => '0.00']))->assertSessionHasErrors('price');
        $this->assertDatabaseCount('menu_items', 0);

        $item = MenuItem::create(['name' => 'ตำปู', 'price_satang' => 5500]);
        $other = MenuItem::create(['name' => 'ตำปลาร้า', 'price_satang' => 6000]);
        $option = $other->options()->create(['name' => 'เพิ่มปู', 'type' => MenuOption::ADDON, 'price_delta_satang' => 1000, 'position' => 0]);
        $input = $this->menuInput(['addons' => [['name' => 'แก้ตัวเลือกผู้อื่น', 'price' => '0', 'id' => $option->id]]]);
        $this->from($create)->post($store, $input)->assertSessionHasErrors('addons.0.id');
        $this->from(route('back-office.menu.edit', $item))->put(route('back-office.menu.update', $item), $input)
            ->assertSessionHasErrors('addons.0.id');
        $this->assertSame('ตำปู', $item->fresh()->name);
        $this->assertSame('เพิ่มปู', $option->fresh()->name);
        $this->assertDatabaseCount('menu_options', 1);
    }

    public function test_mobile_pos_only_shows_available_items_and_rejects_tampered_selections(): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Employee]));
        $session = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะ 1']));
        $index = route('back-office.menu.index');
        $pos = route('back-office.orders.create', $session);
        $submit = route('back-office.orders.store', $session);

        $item = MenuItem::create(['name' => 'ตำหมูยอ', 'price_satang' => 8000]);
        $addon = $item->options()->create(['name' => 'เพิ่มไข่', 'type' => MenuOption::ADDON, 'price_delta_satang' => 1000, 'position' => 0]);
        $mild = $item->options()->create(['name' => 'เผ็ดน้อย', 'type' => MenuOption::SPICE, 'price_delta_satang' => 0, 'position' => 0]);
        $hot = $item->options()->create(['name' => 'เผ็ดมาก', 'type' => MenuOption::SPICE, 'price_delta_satang' => 0, 'position' => 1]);
        $other = MenuItem::create(['name' => 'ตำหอยดอง', 'price_satang' => 6500]);
        $foreign = $other->options()->create(['name' => 'เพิ่มหอยดอง', 'type' => MenuOption::ADDON, 'price_delta_satang' => 500, 'position' => 0]);

        $this->get($pos)->assertOk()->assertSee('ตำหมูยอ')->assertSee('เผ็ดน้อย');
        foreach ([[], [$mild->id, $hot->id], [$mild->id, $addon->id, $addon->id], [$mild->id, $foreign->id]] as $selection) {
            $this->postJson($submit, $this->orderInput($item, $selection))->assertUnprocessable()
                ->assertJsonValidationErrors('items.0.option_ids');
        }

        $this->from($index)->patch(route('back-office.menu.availability', $item), ['is_available' => '0'])->assertRedirect($index);
        $this->get($pos)->assertOk()->assertDontSee('ตำหมูยอ')->assertSee('ตำหอยดอง');
        $this->postJson($submit, $this->orderInput($item, [$mild->id]))->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.menu_item_id');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_mobile_pos_uses_server_prices_and_keeps_existing_order_snapshots_after_edit_and_archive(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $session = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะ 2']));
        $index = route('back-office.menu.index');
        $submit = route('back-office.orders.store', $session);

        $this->actingAs($shop)->post(route('back-office.menu.store'), $this->menuInput())->assertRedirect($index);
        $item = MenuItem::query()->with('options')->sole();
        $addon = $item->options->firstWhere('type', MenuOption::ADDON);
        $spice = $item->options->firstWhere('type', MenuOption::SPICE);
        $this->actingAs($employee)->postJson($submit, $this->orderInput($item, [$addon->id, $spice->id]))
            ->assertCreated()->assertJsonPath('total_satang', 16550);
        $original = OrderItem::query()->sole();
        $this->assertSame(7550, $original->base_price_satang);
        $this->assertSame(8275, $original->unit_price_satang);
        $this->assertSame(['เพิ่มถั่ว', 'เผ็ดน้อย'], array_column($original->options_snapshot, 'name'));

        $this->actingAs($shop)->put(route('back-office.menu.update', $item), $this->menuInput([
            'name' => 'ตำไทยสูตรใหม่',
            'price' => '90',
            'addons' => [],
            'spice_levels' => [['id' => $spice->id, 'name' => 'เผ็ดปานกลาง', 'price' => '2']],
        ]))->assertRedirect($index);

        $this->actingAs($employee)->postJson($submit, $this->orderInput($item, [$addon->id, $spice->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.option_ids');
        $this->postJson($submit, $this->orderInput($item, [$spice->id]))->assertCreated()->assertJsonPath('total_satang', 18400);
        $this->actingAs($shop)->delete(route('back-office.menu.destroy', $item))->assertRedirect();
        $this->actingAs($employee)->postJson($submit, $this->orderInput($item, [$spice->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.menu_item_id');

        $this->assertSoftDeleted($item);
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame('ตำไทย', $original->fresh()->menu_item_name);
        $this->assertSame(16550, $original->fresh()->line_total_satang);
        $this->assertSame($original->options_snapshot, $original->fresh()->options_snapshot);
    }

    private function menuInput(array $overrides = []): array
    {
        return array_replace([
            'name' => 'ตำไทย',
            'description' => 'มะละกอสดกับถั่วคั่ว',
            'price' => '75.50',
            'addons' => [['name' => 'เพิ่มถั่ว', 'price' => '7.25']],
            'spice_levels' => [['name' => 'เผ็ดน้อย', 'price' => '0']],
        ], $overrides);
    }

    private function orderInput(MenuItem $item, array $selection): array
    {
        return [
            'request_id' => (string) Str::uuid(),
            'items' => [[
                'menu_item_id' => $item->id,
                'quantity' => 2,
                'option_ids' => $selection,
                'unit_price_satang' => 1,
                'menu_item_name' => 'ชื่อปลอม',
            ]],
        ];
    }
}
