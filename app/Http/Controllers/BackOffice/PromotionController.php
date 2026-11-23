<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\SavePromotionRequest;
use App\Models\Promotion;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function index(): View
    {
        return view('back-office.promotions.index', [
            'promotions' => Promotion::query()->orderByDesc('id')->paginate(15),
            'now' => CarbonImmutable::now('UTC'),
        ]);
    }

    public function create(): View
    {
        return view('back-office.promotions.form', ['promotion' => new Promotion]);
    }

    public function store(SavePromotionRequest $request): RedirectResponse
    {
        Promotion::query()->create($request->promotionAttributes());

        return to_route('back-office.promotions.index')->with('status', 'สร้างโปรโมชันแล้ว');
    }

    public function edit(Promotion $promotion): View
    {
        return view('back-office.promotions.form', ['promotion' => $promotion]);
    }

    public function update(SavePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($request->promotionAttributes());

        return to_route('back-office.promotions.index')->with('status', 'บันทึกโปรโมชันแล้ว');
    }

    public function updateStatus(Request $request, Promotion $promotion): RedirectResponse
    {
        $request->validate(
            ['is_active' => ['required', 'boolean']],
            ['is_active.*' => 'กรุณาระบุสถานะโปรโมชันให้ถูกต้อง'],
        );

        $active = $request->boolean('is_active');
        Promotion::query()->whereKey($promotion->getKey())->update(['is_active' => $active]);

        return redirect()->back()->with('status', $active ? 'เปิดโปรโมชันแล้ว' : 'ปิดโปรโมชันแล้ว');
    }
}
