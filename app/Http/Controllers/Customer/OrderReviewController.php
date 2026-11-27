<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\Reviews\CustomerReviewEligibility;
use App\Services\Reviews\VerifiedOrderOwnership;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderReviewController extends Controller
{
    public function index(Request $request): View
    {
        $memberId = $request->user()->id;
        $roundFilter = max(0, $request->integer('round'));
        $orders = Order::query()->where('customer_user_id', $memberId)
            ->when($roundFilter, fn ($query) => $query->where('table_session_id', $roundFilter))
            ->with(['items.review' => fn ($query) => $query->where('user_id', $memberId), 'tableSession'])
            ->latest('id')->paginate(10)->appends($roundFilter ? ['round' => $roundFilter] : []);

        return view('customer.orders', compact('orders', 'roundFilter'));
    }

    public function store(Request $request, int $order, int $item, CustomerReviewEligibility $eligibility): RedirectResponse
    {
        $member = $request->user();
        $owned = Order::query()->where('customer_user_id', $member->id)->findOrFail($order);
        abort_if($owned->status === OrderStatus::Cancelled, 409, 'ออเดอร์นี้ถูกยกเลิก จึงรีวิวไม่ได้');
        $line = $owned->items()->findOrFail($item);
        abort_if($line->chargedQuantity() < 1, 409, 'รายการนี้ถูกตัดออกจากบิล จึงรีวิวไม่ได้');
        abort_if($owned->tableSession->closed_at === null, 409, 'เขียนรีวิวได้หลังปิดรอบโต๊ะ');
        abort_unless($owned->tableSession->isWithinClosedRoundWindow(), 409, 'หมดเวลารีวิวแล้ว');
        $fields = $eligibility->validateSubmission($member, $line, new VerifiedOrderOwnership($owned->id, $member->id), $request->all());
        $review = new Review;
        $review->orderItem()->associate($line);
        $review->customer()->associate($member);
        $review->rating = $fields['rating'];
        $review->comment = $fields['comment'] ?? null;
        try {
            $review->saveOrFail();
        } catch (UniqueConstraintViolationException) {
            abort(409, 'รายการอาหารนี้มีรีวิวแล้ว');
        }

        return to_route('customer.orders.index', $request->integer('round') === $owned->table_session_id ? ['round' => $owned->table_session_id] : [])
            ->with('status', 'บันทึกรีวิวแล้ว');
    }
}
