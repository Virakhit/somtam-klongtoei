<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveShopBankAccountRequest;
use App\Http\Requests\SaveShopPaymentQrRequest;
use App\Models\ShopPaymentSetting;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ShopPaymentSettingsController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect(route('back-office.settings.index').'#shop-payments');
    }

    public function updateQr(SaveShopPaymentQrRequest $request, ShopPaymentQr $qr): RedirectResponse
    {
        $target = route('back-office.settings.index').'#shop-pay-qr';

        try {
            $qr->replace($request->file('qr_image'));
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect($target)->withErrors($exception->errors(), 'shopQr');
        }

        return redirect($target)->with('shop_qr_status', 'บันทึกรูป QR แล้ว ลูกค้าใช้รูปใหม่ในหน้าชำระเงินได้');
    }

    public function destroyQr(ShopPaymentQr $qr): RedirectResponse
    {
        $qr->remove();

        return redirect(route('back-office.settings.index').'#shop-pay-qr')
            ->with('shop_qr_status', 'นำรูป QR ออกแล้ว หน้าชำระเงินจะแสดงวิธีที่ยังใช้งานได้');
    }

    public function updateBank(SaveShopBankAccountRequest $request): RedirectResponse
    {
        $account = [
            'bank_name' => $request->validated('bank_name'),
            'account_holder' => $request->validated('account_holder'),
            'account_number' => $request->validated('account_number'),
        ];
        ShopPaymentSetting::query()->whereKey(ShopPaymentSetting::PROFILE_ID)->update($account);

        return redirect(route('back-office.settings.index').'#shop-pay-bank')->with('shop_bank_status',
            $account['account_number'] !== null
                ? 'บันทึกบัญชีรับโอนแล้ว ลูกค้าเห็นข้อมูลในหน้าชำระเงิน'
                : 'นำบัญชีรับโอนออกแล้ว',
        );
    }
}
