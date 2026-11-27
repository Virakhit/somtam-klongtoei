<?php

namespace App\Http\Controllers\Ordering;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class CustomerReviewController extends Controller
{
    public function __invoke(): View
    {
        $reviews = DB::table('reviews')
            ->join('order_items', 'order_items.id', '=', 'reviews.order_item_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '<>', OrderStatus::Cancelled->value)
            ->whereColumn('order_items.quantity', '>', 'order_items.cancelled_quantity')
            ->orderByDesc('reviews.created_at')
            ->orderByDesc('reviews.id')
            ->simplePaginate(15, ['order_items.menu_item_name', 'reviews.rating', 'reviews.comment', 'reviews.reply']);

        return view('ordering.reviews.index', compact('reviews'));
    }
}
