<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Reviews\OrderClaim;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ], [
            'email.*' => 'กรอกอีเมลให้ถูกต้อง',
            'password.*' => 'กรอกรหัสผ่านให้ถูกต้อง',
        ]);

        $email = $credentials['email'];
        $key = 'customer-login:'.hash('sha256', Str::lower($email).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return to_route('customer.login')->onlyInput('email')
                ->withErrors(['login' => 'กรุณารอ '.RateLimiter::availableIn($key).' วินาที แล้วลองอีกครั้ง']);
        }

        $selection = OrderClaim::guestSelection();
        if (! Auth::attempt([
            'email' => static fn (Builder $query) => $query->whereLoginEmail($email),
            'password' => $credentials['password'],
            'back_office_role' => null,
            'back_office_suspended_at' => null,
        ])) {
            RateLimiter::hit($key, 60);

            return to_route('customer.login')->onlyInput('email')
                ->withErrors(['login' => 'ตรวจสอบอีเมลและรหัสผ่าน แล้วลองอีกครั้ง']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return OrderClaim::afterLogin($selection, $request->user());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('customer.login');
    }
}
