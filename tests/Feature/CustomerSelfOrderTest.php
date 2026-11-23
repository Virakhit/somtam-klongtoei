<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Table;
use App\Services\OrderService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerSelfOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_uses_shop_categories_and_keeps_older_uncategorized_items_available(): void
    {
        $round = app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบ']));
        MenuItem::create(['name' => 'ตำไทย', 'category' => 'ส้มตำ', 'price_satang' => 6500]);
        MenuItem::create(['name' => 'ชาเย็น', 'price_satang' => 3500]);
        MenuItem::create(['name' => 'ขายหมดชั่วคราว', 'category' => 'เมนูที่ซ่อน', 'price_satang' => 6500, 'is_available' => false]);
        $placeholder = asset('images/menu-item-placeholder.webp');

        $this->get(route('ordering.orders.create', $round->qr_token))
            ->assertOk()
            ->assertSee('เลือกหมวดอาหาร')
            ->assertSee('ส้มตำ')
            ->assertSee('อื่น ๆ')
            ->assertSee('ตำไทย')
            ->assertSee('ชาเย็น')
            ->assertSee('src="'.$placeholder.'" alt="" loading="lazy"', false)
            ->assertSee('class="so-detail-photo" src="'.$placeholder.'"', false)
            ->assertDontSee('ขายหมดชั่วคราว')
            ->assertDontSee('เมนูที่ซ่อน')
            ->assertSee(route('ordering.payments.show', $round->qr_token, absolute: false));
    }

    public function test_order_status_uses_its_table_round_and_only_shows_public_snapshots(): void
    {
        $sessions = app(TableSessionService::class);
        $round = $sessions->open(Table::create(['name' => 'โต๊ะหนึ่ง']));
        $other = $sessions->open(Table::create(['name' => 'โต๊ะอื่น']));
        $orders = app(OrderService::class);
        $item = MenuItem::create(['name' => 'คอหมูย่าง', 'price_satang' => 9500]);
        $otherItem = MenuItem::create(['name' => 'ปลาทอด', 'price_satang' => 12500]);
        $requestId = (string) Str::uuid();

        $order = $orders->placeFromQr($round->qr_token, [
            'request_id' => $requestId,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
        ])['order'];
        $orders->placeFromQr($other->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $otherItem->id, 'quantity' => 1]],
        ]);
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Ready]);
        $item->update(['name' => 'ชื่อที่เพิ่งเปลี่ยน']);

        $url = route('ordering.orders.index', $round->qr_token);
        $this->get($url)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('พร้อมเสิร์ฟ')
            ->assertSee('2 × คอหมูย่าง')
            ->assertSee('190.00')
            ->assertDontSee('ชื่อที่เพิ่งเปลี่ยน')
            ->assertDontSee('ปลาทอด')
            ->assertDontSee($requestId);

        $round->forceFill(['closed_at' => now()])->save();
        $this->get($url)->assertNotFound()->assertDontSee('คอหมูย่าง');
    }
}
