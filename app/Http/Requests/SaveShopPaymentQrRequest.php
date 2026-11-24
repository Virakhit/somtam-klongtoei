<?php

namespace App\Http\Requests;

class SaveShopPaymentQrRequest extends ShopSettingsFormRequest
{
    protected $errorBag = 'shopQr';

    protected function getRedirectUrl(): string
    {
        return route('back-office.settings.index').'#shop-pay-qr';
    }

    public function rules(): array
    {
        return [
            'qr_image' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'qr_image.required' => 'กรุณาเลือกรูป QR รับเงินของร้าน',
            'qr_image.image' => 'กรุณาเลือกไฟล์ PNG, JPG หรือ WebP',
            'qr_image.mimes' => 'กรุณาเลือกไฟล์ PNG, JPG หรือ WebP',
            'qr_image.max' => 'รูป QR ต้องมีขนาดไม่เกิน 2 MB',
            'qr_image.uploaded' => 'อัปโหลดไม่สำเร็จ กรุณาเลือกไฟล์ขนาดไม่เกิน 2 MB แล้วลองอีกครั้ง',
            'qr_image.dimensions' => 'ความกว้างและความสูงต้องไม่เกิน 4,096 พิกเซล',
        ];
    }
}
