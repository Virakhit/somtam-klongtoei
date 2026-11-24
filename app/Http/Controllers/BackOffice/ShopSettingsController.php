<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveShopSettingsRequest;
use App\Models\ShopPaymentSetting;
use App\Models\ShopSetting;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class ShopSettingsController extends Controller
{
    public function index(ShopPaymentQr $qr): Response
    {
        $settings = ShopPaymentSetting::current();

        return response()->view('back-office.settings.index', [
            'settings' => $settings,
            'qrUrl' => $qr->url($settings),
        ], headers: ['Cache-Control' => 'no-store, private']);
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

        return redirect(route('back-office.settings.index').'#shop-settings-profile')
            ->with('shop_profile_status', 'บันทึกการตั้งค่าร้านแล้ว');
    }
}
