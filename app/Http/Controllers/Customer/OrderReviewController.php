<?php

namespace App\Http\Controllers\Customer;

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
        $orders = Order::query()->where('customer_user_id', $memberId)
            ->with(['items.review' => fn ($query) => $query->where('user_id', $memberId), 'tableSession'])
            ->latest('id')->paginate(10);

        return view('customer.orders', compact('orders'));
    }

    public function store(Request $request, int $order, int $item, CustomerReviewEligibility $eligibility): RedirectResponse
    {
        $member = $request->user();
        $owned = Order::query()->where('customer_user_id', $member->id)->findOrFail($order);
        $line = $owned->items()->findOrFail($item);
        abort_if($owned->tableSession->closed_at === null, 409, 'เขียนรีวิวได้หลังปิดรอบโต๊ะ');
        $fields = $eligibility->validateSubmission($member, $line, new VerifiedOrderOwnership($owned->id, $member->id), $request->all());
        $review = new Review;
        $review->orderItem()->associate($line);
        $review->customer()->associate($member);
        $review->rating = $fields['rating'];
        $review->comment = $fields['comment'] ?? null;
        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            abort(409, 'รายการอาหารนี้มีรีวิวแล้ว');
        }

        return to_route('customer.orders.index')->with('status', 'บันทึกรีวิวแล้ว');
    }
}
