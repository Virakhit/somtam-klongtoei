<?php

namespace App\Http\Requests;

class SaveShopBankAccountRequest extends ShopSettingsFormRequest
{
    protected $errorBag = 'shopBank';

    protected function getRedirectUrl(): string
    {
        return route('back-office.settings.index').'#shop-pay-bank';
    }

    public function rules(): array
    {
        return [
            'bank_name' => ['nullable', 'required_with:account_holder,account_number', 'string', 'max:80', 'not_regex:/[\x00-\x1F\x7F]/'],
            'account_holder' => ['nullable', 'required_with:bank_name,account_number', 'string', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/'],
            'account_number' => ['nullable', 'required_with:bank_name,account_holder', 'string', 'regex:/\A[0-9]{6,20}\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'required_with' => 'กรุณากรอก :attribute ให้ครบ',
            'string' => ':attribute ต้องเป็นข้อความ',
            'max' => ':attribute ยาวได้ไม่เกิน :max ตัวอักษร',
            'not_regex' => ':attribute มีอักขระที่ใช้ไม่ได้',
            'account_number.regex' => 'กรอกเลขบัญชี 6–20 หลักติดกันโดยคงเลขศูนย์ด้านหน้า',
        ];
    }

    public function attributes(): array
    {
        return [
            'bank_name' => 'ธนาคาร',
            'account_holder' => 'ชื่อบัญชี',
            'account_number' => 'เลขบัญชี',
        ];
    }
}
