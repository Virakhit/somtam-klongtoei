<?php

namespace App\Http\Requests;

class SaveShopSettingsRequest extends ShopSettingsFormRequest
{
    protected $errorBag = 'shopProfile';

    protected function getRedirectUrl(): string
    {
        return route('back-office.settings.index').'#shop-settings-profile';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1F\x7F]/'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/\A(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*\z)\+?[0-9][0-9 ()-]*\z/'],
            'address' => ['nullable', 'string', 'max:500', 'not_regex:/\x00/'],
            'opening_hours' => ['nullable', 'string', 'max:255', 'not_regex:/\x00/'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'กรุณากรอก:attribute',
            'string' => ':attributeต้องเป็นข้อความ',
            'max' => ':attributeต้องมีความยาวไม่เกิน :max ตัวอักษร',
            'not_regex' => ':attributeมีอักขระที่ใช้ไม่ได้',
            'phone.regex' => 'กรุณากรอกเบอร์โทรที่มีตัวเลข 7–15 หลัก เช่น 02-123-4567',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'ชื่อร้าน',
            'phone' => 'เบอร์โทรร้าน',
            'address' => 'ที่อยู่ร้าน',
            'opening_hours' => 'เวลาเปิดบริการ',
        ];
    }
}
