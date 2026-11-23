<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Reviews\CustomerReviewEligibility;
use App\Services\Reviews\VerifiedOrderOwnership;
use App\Services\TableSessionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackOfficeReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_customer_accounts_cannot_view_or_reply_in_the_back_office(): void
    {
        $review = $this->createReview($this->orderItem($this->openSession()));
        $indexUrl = route('back-office.reviews.index');
        $replyUrl = route('back-office.reviews.reply', $review);

        $this->get($indexUrl)->assertRedirect(route('login'));
        $this->patch($replyUrl, ['reply' => 'ข้อความ'])->assertRedirect(route('login'));

        $this->actingAs($review->customer)->get($indexUrl)->assertForbidden();
        $this->patch($replyUrl, ['reply' => 'ข้อความ'])->assertForbidden();
        $this->assertNull($review->fresh()->reply);
    }

    public function test_empty_index_shows_that_no_customer_reviews_exist(): void
    {
        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);

        $this->actingAs($employee)->get(route('back-office.reviews.index'))
            ->assertOk()->assertSee('ยังไม่มีรีวิวจากลูกค้า');
    }

    #[DataProvider('staffRoles')]
    public function test_staff_view_order_snapshots_and_only_shop_or_admin_can_reply(BackOfficeRole $role, bool $canReply): void
    {
        $item = $this->orderItem($this->openSession());
        $menu = MenuItem::findOrFail($item->menu_item_id);
        $menu->update(['name' => 'ชื่อใหม่บนเมนู', 'price_satang' => 9900]);
        $menu->options()->sole()->update(['name' => 'ชื่อตัวเลือกใหม่']);
        $review = $this->createReview($item);
        $staff = User::factory()->create(['back_office_role' => $role]);
        $indexUrl = route('back-office.reviews.index');
        $replyUrl = route('back-office.reviews.reply', ['review' => $review, 'page' => 1]);

        $page = $this->actingAs($staff)->get($indexUrl)->assertOk()
            ->assertSee($review->customer->name)->assertSee('รสชาติดี')->assertSee('คะแนน 4/5')
            ->assertSee('ส้มตำไทย')->assertSee('เพิ่มไข่เค็ม')->assertSee('+฿10.00')
            ->assertSee('฿65.00')->assertSee('฿130.00')->assertSee('จำนวน 2')
            ->assertSee('ออเดอร์ #'.$item->order_id)->assertSee('รายการ #'.$item->id)
            ->assertDontSee('ชื่อใหม่บนเมนู')->assertDontSee('ชื่อตัวเลือกใหม่');

        if (! $canReply) {
            $page->assertDontSee('ตอบรีวิว');
            $this->patch($replyUrl, ['reply' => 'ขอบคุณ'])->assertForbidden();
            $this->assertNull($review->fresh()->reply);

            return;
        }

        $page->assertSee('ตอบรีวิว');
        $this->patch($replyUrl, ['reply' => 'ขอบคุณ', 'replied_by' => $review->user_id, 'rating' => 1])
            ->assertRedirect($indexUrl.'?page=1#review-'.$review->id)
            ->assertSessionHas('review_status', 'บันทึกคำตอบแล้ว');
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 4,
            'reply' => 'ขอบคุณ',
            'replied_by' => $staff->id,
        ]);
        $this->assertNotNull($review->fresh()->replied_at);

        $employee = User::factory()->create(['back_office_role' => BackOfficeRole::Employee]);
        $this->actingAs($employee)->get($indexUrl)->assertOk()
            ->assertSee('คำตอบจากร้าน')->assertSee('ขอบคุณ')->assertSee($staff->name)->assertDontSee('แก้ไขคำตอบ');
    }

    public static function staffRoles(): array
    {
        return [
            'shop' => [BackOfficeRole::Shop, true],
            'admin' => [BackOfficeRole::Admin, true],
            'employee' => [BackOfficeRole::Employee, false],
        ];
    }

    public function test_shop_can_replace_the_reply_and_records_the_latest_responder(): void
    {
        $admin = User::factory()->create(['back_office_role' => BackOfficeRole::Admin]);
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $review = $this->createReview($this->orderItem($this->openSession()));
        $replyUrl = route('back-office.reviews.reply', $review);

        $this->actingAs($admin)->patch($replyUrl, ['reply' => 'คำตอบเดิม'])->assertRedirect();
        $this->actingAs($shop)->get(route('back-office.reviews.index'))->assertOk()->assertSee('แก้ไขคำตอบ');
        $this->patch($replyUrl, ['reply' => 'คำตอบล่าสุด'])->assertRedirect();

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'reply' => 'คำตอบล่าสุด', 'replied_by' => $shop->id]);
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_invalid_reply_is_rejected_and_the_index_renders_the_reply_error(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $review = $this->createReview($this->orderItem($this->openSession()));
        $indexUrl = route('back-office.reviews.index');
        $replyUrl = route('back-office.reviews.reply', $review);

        $this->actingAs($shop);
        foreach ([' ', str_repeat('ก', 2001), ['ข้อความ']] as $invalidReply) {
            $this->from($indexUrl)->patch($replyUrl, ['reply' => $invalidReply])
                ->assertRedirect($indexUrl)->assertSessionHasErrorsIn('review'.$review->id, ['reply']);
        }

        $this->withCookie(config('session.cookie'), session()->getId())->get($indexUrl)
            ->assertOk()->assertSee('คำตอบต้องเป็นข้อความ');
        $this->assertNull($review->fresh()->reply);
    }

    public function test_order_id_alone_cannot_be_used_to_link_an_order(): void
    {
        $item = $this->orderItem($this->openSession());
        $member = User::factory()->create();

        $this->expectException(AuthorizationException::class);
        app(CustomerReviewEligibility::class)->authorizeLink($member, $item->order_id, null);
    }

    public function test_another_member_cannot_link_an_order_using_the_owners_proof(): void
    {
        $item = $this->orderItem($this->openSession());
        $owner = User::factory()->create();
        $otherMember = User::factory()->create();
        $proof = new VerifiedOrderOwnership($item->order_id, $owner->id);

        $this->expectException(AuthorizationException::class);
        app(CustomerReviewEligibility::class)->authorizeLink($otherMember, $item->order_id, $proof);
    }

    public function test_own_order_proof_cannot_be_reused_to_review_another_order_in_the_same_round(): void
    {
        $round = $this->openSession();
        $ownItem = $this->orderItem($round);
        $otherItem = $this->orderItem($round);
        $member = User::factory()->create();
        $proof = new VerifiedOrderOwnership($ownItem->order_id, $member->id);
        $otherItem->order_id = $ownItem->order_id;

        $this->expectException(AuthorizationException::class);
        app(CustomerReviewEligibility::class)->validateSubmission($member, $otherItem, $proof, [
            'rating' => 5,
            'order_id' => $ownItem->order_id,
        ]);
    }

    public function test_review_with_ids_in_the_payload_and_no_verified_ownership_is_rejected(): void
    {
        $member = User::factory()->create();
        $item = $this->orderItem($this->openSession());

        $this->expectException(AuthorizationException::class);
        app(CustomerReviewEligibility::class)->validateSubmission($member, $item, null, [
            'rating' => 5,
            'order_id' => $item->order_id,
            'order_item_id' => $item->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_staff_account_cannot_review_as_a_customer_member(): void
    {
        $staff = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $item = $this->orderItem($this->openSession());

        $this->expectException(AuthorizationException::class);
        app(CustomerReviewEligibility::class)->validateSubmission(
            $staff, $item, new VerifiedOrderOwnership($item->order_id, $staff->id), ['rating' => 5],
        );
    }

    public function test_verified_owner_can_validate_review_fields_and_id_fields_do_not_pass_validation(): void
    {
        $item = $this->orderItem($this->openSession());
        $member = User::factory()->create();
        $proof = new VerifiedOrderOwnership($item->order_id, $member->id);
        $eligibility = app(CustomerReviewEligibility::class);

        $eligibility->authorizeLink($member, $item->order_id, $proof);
        $this->assertSame(['rating' => '5', 'comment' => 'อร่อย'], $eligibility->validateSubmission($member, $item, $proof, [
            'rating' => '5',
            'comment' => 'อร่อย',
            'order_id' => $item->order_id + 1,
            'user_id' => $member->id + 1,
        ]));

        try {
            $eligibility->validateSubmission($member, $item, $proof, ['rating' => 6, 'comment' => str_repeat('ก', 2001)]);
            $this->fail('Invalid review fields passed validation.');
        } catch (ValidationException $exception) {
            $this->assertSame(['rating', 'comment'], array_keys($exception->errors()));
        }
    }

    public function test_unscoped_order_ids_and_back_office_cannot_create_a_customer_review(): void
    {
        $member = User::factory()->create();
        $item = $this->orderItem($this->openSession());

        $this->actingAs($member)->post('/orders/'.$item->order_id.'/claim')->assertNotFound();
        $this->post('/order-items/'.$item->id.'/reviews', ['rating' => 5])->assertNotFound();
        $this->post('/back-office/reviews', ['rating' => 5, 'order_item_id' => $item->id])->assertMethodNotAllowed();
        $this->assertDatabaseCount('reviews', 0);
    }

    private function openSession(): TableSession
    {
        $table = Table::create(['name' => 'โต๊ะทดสอบ']);

        return app(TableSessionService::class)->open($table);
    }

    private function orderItem(TableSession $session): OrderItem
    {
        $menu = MenuItem::create(['name' => 'ส้มตำไทย', 'price_satang' => 5500, 'is_available' => true]);
        $option = $menu->options()->create([
            'type' => MenuOption::ADDON,
            'name' => 'เพิ่มไข่เค็ม',
            'price_delta_satang' => 1000,
            'position' => 0,
        ]);

        $result = app(OrderService::class)->placeFromQr($session->qr_token, [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2, 'option_ids' => [$option->id]]],
        ]);

        return $result['order']->items()->sole();
    }

    private function createReview(OrderItem $item): Review
    {
        return Review::forceCreate([
            'order_item_id' => $item->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 4,
            'comment' => 'รสชาติดี',
        ]);
    }
}
