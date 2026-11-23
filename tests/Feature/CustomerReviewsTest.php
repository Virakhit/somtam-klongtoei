<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\TableSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_menu_links_to_the_empty_read_only_review_page(): void
    {
        $session = $this->openSession();
        $url = route('ordering.reviews.index');

        $this->get(route('ordering.orders.create', $session->qr_token))->assertOk()
            ->assertSee('href="'.$url.'"', false)->assertSeeText('อ่านรีวิวอาหาร');
        $this->get($url)->assertOk()->assertSeeText('ยังไม่มีรีวิวอาหาร')
            ->assertDontSee($session->qr_token)->assertDontSee('<form', false);
        $this->post($url, ['rating' => 5])->assertMethodNotAllowed();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_guest_sees_only_public_review_fields_and_the_saved_shop_reply_as_text(): void
    {
        $session = $this->openSession();
        $item = $this->orderItem($session);
        $customer = User::factory()->create();
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $review = Review::forceCreate([
            'user_id' => $customer->id, 'order_item_id' => $item->id,
            'rating' => 4, 'comment' => '<em>รสชาติดี</em>',
        ]);
        $reply = '<b>ขอบคุณค่ะ</b>';
        $replyUrl = route('back-office.reviews.reply', $review);
        $this->actingAs($shop)->patch($replyUrl, ['reply' => $reply])->assertRedirect();
        $this->app['auth']->guard()->logout();

        $response = $this->get(route('ordering.reviews.index'))->assertOk()
            ->assertSeeText('คะแนน 4/5')->assertSeeText('คำตอบจากร้าน')
            ->assertDontSee('<form', false)->assertDontSee($replyUrl);
        foreach ([$item->menu_item_name, $review->comment, $reply] as $content) {
            $response->assertSee($content)->assertDontSee($content, false);
        }
        foreach ([$customer->name, $customer->email, $shop->name, $shop->email, $session->qr_token,
            $session->table->name, $item->order->request_id, 'ออเดอร์ #'.$item->order_id, 'จำนวน 2', '฿'] as $private) {
            $response->assertDontSee($private);
        }
        $this->assertEqualsCanonicalizing(
            ['menu_item_name', 'rating', 'comment', 'reply'],
            array_keys((array) $response->viewData('reviews')->first()),
        );
    }

    public function test_rating_only_reviews_are_paginated_newest_first(): void
    {
        $session = $this->openSession();
        $member = User::factory()->create();
        $this->freezeTime();

        for ($i = 1; $i <= 16; $i++) {
            $item = $this->orderItem($session, sprintf('อาหารลำดับ %02d', $i));
            Review::forceCreate(['user_id' => $member->id, 'order_item_id' => $item->id, 'rating' => 5]);
        }

        $url = route('ordering.reviews.index');
        $this->get($url)->assertOk()->assertSeeInOrder(['อาหารลำดับ 16', 'อาหารลำดับ 02'])
            ->assertSee($url.'?page=2')->assertDontSee('อาหารลำดับ 01')->assertDontSee('คำตอบจากร้าน');
        $this->get($url.'?page=2')->assertOk()->assertSee('อาหารลำดับ 01')
            ->assertSee('คะแนน 5/5')->assertSee($url.'?page=1')->assertDontSee('อาหารลำดับ 02');
    }

    private function openSession(): TableSession
    {
        return app(TableSessionService::class)->open(Table::create(['name' => 'โต๊ะทดสอบภายใน']));
    }

    private function orderItem(TableSession $session, string $name = 'ส้มตำ <ไทย>'): OrderItem
    {
        $menu = MenuItem::create(['name' => $name, 'price_satang' => 7500, 'is_available' => true]);
        $result = app(OrderService::class)->placeFromQr($session->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]],
        ]);

        return $result['order']->items()->sole();
    }
}
