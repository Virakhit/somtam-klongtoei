<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveShopSettingsRequest;
use App\Models\ShopSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopSettingsController extends Controller
{
    public function index(): View
    {
        return view('back-office.settings.index');
    }

    public function update(SaveShopSettingsRequest $request): RedirectResponse
    {
        $profile = $request->validated() + [
            'phone' => null,
            'address' => null,
            'opening_hours' => null,
        ];

        ShopSetting::query()->upsert(
            [['id' => ShopSetting::PROFILE_ID] + $profile],
            ['id'],
            array_keys($profile),
        );

        return to_route('back-office.settings.index')->with('status', 'บันทึกการตั้งค่าร้านแล้ว');
    }
}
