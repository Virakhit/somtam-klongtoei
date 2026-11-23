<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = Review::query()
            ->with(['customer', 'orderItem', 'responder'])
            ->latest()
            ->orderByDesc('id')
            ->simplePaginate(15);

        return view('back-office.reviews.index', compact('reviews'));
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validateWithBag('review'.$review->getKey(), [
            'reply' => ['required', 'string', 'max:2000'],
        ], [
            'reply.required' => 'กรุณากรอกข้อความตอบกลับ',
            'reply.string' => 'คำตอบต้องเป็นข้อความ',
            'reply.max' => 'คำตอบต้องยาวไม่เกิน 2,000 ตัวอักษร',
        ]);

        $review->reply = $validated['reply'];
        $review->responder()->associate($request->user());
        $review->replied_at = now();
        $review->save();

        $indexUrl = route('back-office.reviews.index', [
            'page' => max(1, $request->integer('page', 1)),
        ]);

        return redirect()->to($indexUrl.'#review-'.$review->getKey())
            ->with('review_status', 'บันทึกคำตอบแล้ว');
    }
}
