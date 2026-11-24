<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateEmployeeAccountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($username = $this->input('username'))) {
            $this->merge(['username' => Str::lower($username)]);
        }
    }

    public function rules(): array
    {
        return [
            'username' => ['bail', 'required', 'string', 'alpha_dash', 'max:64', Rule::unique(User::class, 'username')],
            'password' => [
                'bail', 'required', 'string', 'min:12',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('รหัสผ่านต้องไม่เกิน 72 ไบต์และไม่มีอักขระ NUL');
                    }
                },
            ],
            'role' => ['missing'],
            'back_office_role' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'กรอกชื่อผู้ใช้',
            'username.alpha_dash' => 'ใช้ตัวอักษร ตัวเลข ขีดกลาง หรือขีดล่างเท่านั้น',
            'username.max' => 'กรอกชื่อผู้ใช้ไม่เกิน 64 ตัวอักษร',
            'username.unique' => 'ชื่อผู้ใช้นี้มีบัญชีอื่นใช้งานอยู่',
            'username.string' => 'กรอกชื่อผู้ใช้ให้ถูกต้อง',
            'password.required' => 'กรอกรหัสผ่าน',
            'password.min' => 'ตั้งรหัสผ่านอย่างน้อย 12 ตัวอักษร',
            'password.string' => 'กรอกรหัสผ่านให้ถูกต้อง',
            'role.missing' => 'ระบบกำหนดให้บัญชีใหม่มีสิทธิ์พนักงาน',
            'back_office_role.missing' => 'ระบบกำหนดให้บัญชีใหม่มีสิทธิ์พนักงาน',
        ];
    }
}
