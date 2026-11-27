<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\UniqueEmail;
use App\Services\Reviews\OrderClaim;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $member = new User;
        $this->saveProfile($request, $member);
        $selection = OrderClaim::guestSelection();
        Auth::login($member);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return OrderClaim::afterLogin($selection, $request->user());
    }

    public function edit(Request $request): View
    {
        return view('customer.profile', ['member' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->saveProfile($request, $request->user());

        return to_route('customer.profile')->with('status', 'บันทึกข้อมูลบัญชีแล้ว');
    }

    private function saveProfile(Request $request, User $member): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new UniqueEmail(
                $member->exists ? (int) $member->getKey() : null,
                $member->exists ? $member->email : null,
            )],
        ];

        if (! $member->exists) {
            $rules['password'] = [
                'bail', 'required', 'string', 'min:12', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('รหัสผ่านต้องไม่เกิน 72 ไบต์และไม่มีอักขระ NUL');
                    }
                },
            ];
        }

        $data = $request->validate($rules, [
            'name.*' => 'กรอกชื่อไม่เกิน 255 ตัวอักษร',
            'email.required' => 'กรอกอีเมลให้ถูกต้อง',
            'email.email' => 'กรอกอีเมลให้ถูกต้อง',
            'email.max' => 'กรอกอีเมลให้ถูกต้อง',
            'email.unique' => 'อีเมลนี้มีบัญชีอื่นใช้งานอยู่',
            'password.min' => 'ตั้งรหัสผ่านอย่างน้อย 12 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านทั้งสองช่องต้องตรงกัน',
            'password.*' => 'กรอกรหัสผ่านให้ถูกต้อง',
        ]);

        $member->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (isset($data['password'])) {
            $member->password = Hash::make($data['password']);
        }
        if ($member->isDirty('email')) {
            $member->email_verified_at = null;
        }

        try {
            $member->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'อีเมลนี้มีบัญชีอื่นใช้งานอยู่']);
        }
    }
}
