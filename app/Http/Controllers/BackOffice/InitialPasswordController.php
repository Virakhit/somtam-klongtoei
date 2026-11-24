<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class InitialPasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('back-office.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'password' => [
                'bail', 'required', 'string', 'min:12', 'confirmed',
                function (string $attribute, string $value, Closure $fail) use ($user): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('รหัสผ่านต้องมีขนาดไม่เกิน 72 ไบต์และไม่มีอักขระ NUL');
                    } elseif (Hash::check($value, $user->getAuthPassword())) {
                        $fail('ใช้รหัสผ่านใหม่ที่ต่างจากรหัสเริ่มต้น');
                    }
                },
            ],
        ], [
            'password.required' => 'กรอกรหัสผ่านใหม่',
            'password.string' => 'กรอกรหัสผ่านให้ถูกต้อง',
            'password.min' => 'ตั้งรหัสผ่านอย่างน้อย 12 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านใหม่ทั้งสองช่องต้องตรงกัน',
        ]);

        $updated = User::query()
            ->whereKey($user->getKey())
            ->where('must_change_password', true)
            ->where('password', $user->getAuthPassword())
            ->where('back_office_session_version', $user->back_office_session_version)
            ->whereNull('back_office_suspended_at')
            ->update([
                'password' => Hash::make($validated['password']),
                'must_change_password' => false,
                'remember_token' => null,
            ]);

        abort_unless($updated === 1, 409, 'ข้อมูลบัญชีเปลี่ยนแล้ว กรุณาเข้าสู่ระบบอีกครั้ง');

        Auth::login($user->refresh());

        return redirect()->route($user->back_office_role->dashboardRoute());
    }
}
