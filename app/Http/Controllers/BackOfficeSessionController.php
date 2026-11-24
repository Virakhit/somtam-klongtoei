<?php

namespace App\Http\Controllers;

use App\Enums\BackOfficeRole;
use App\Http\Middleware\RejectSuspendedBackOfficeSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BackOfficeSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        return $this->authenticate($request);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        return $this->authenticate($request, BackOfficeRole::Employee);
    }

    private function authenticate(Request $request, ?BackOfficeRole $role = null): RedirectResponse
    {
        $loginRoute = $role?->loginRoute() ?? 'login';
        $identifier = $role === BackOfficeRole::Employee && $request->exists('username') ? 'username' : 'email';
        $rules = [
            $identifier => $identifier === 'email' ? ['required', 'string', 'email', 'max:255'] : ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'remember' => ['sometimes', 'boolean'],
        ];

        if ($role === null) {
            $rules['role'] = ['required', Rule::enum(BackOfficeRole::class)->only([BackOfficeRole::Shop, BackOfficeRole::Admin])];
        }

        $validator = Validator::make($request->all(), $rules, [
            'email.*' => 'กรอกอีเมลให้ถูกต้อง',
            'username.*' => 'กรอกชื่อผู้ใช้หรืออีเมลพนักงาน',
            'password.required' => 'กรอกรหัสผ่าน',
            'password.*' => 'ตรวจสอบรหัสผ่านแล้วลองอีกครั้ง',
            'role.*' => 'เลือกประเภทบัญชีร้านค้าหรือผู้ดูแลระบบ',
            'remember.*' => 'ตรวจสอบตัวเลือกจดจำการเข้าสู่ระบบ',
        ]);

        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route($loginRoute));
        }

        $credentials = $validator->validated();
        $role ??= BackOfficeRole::from($credentials['role']);
        $identity = $credentials[$identifier];
        $identityColumn = $identifier === 'username' && ! str_contains($identity, '@') ? 'username' : 'email';

        $key = 'back-office-login:'.hash('sha256', Str::lower($identity).'|'.$request->ip());
        $login = redirect()->route($loginRoute);
        $oldInput = $request->only($identifier, 'role', 'remember');

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return $login->withInput($oldInput)
                ->withErrors(['login' => "ลองเข้าสู่ระบบอีกครั้งใน {$seconds} วินาที"]);
        }

        $authenticated = Auth::attempt([
            $identityColumn => $identityColumn === 'username' ? Str::lower($identity) : $identity,
            'password' => $credentials['password'],
            'back_office_role' => $role->value,
            'back_office_suspended_at' => null,
        ], $request->boolean('remember'));

        if (! $authenticated) {
            RateLimiter::hit($key, 60);

            return $login->withInput($oldInput)->withErrors([
                'login' => $role === BackOfficeRole::Employee
                    ? 'ตรวจสอบชื่อผู้ใช้หรืออีเมลและรหัสผ่านของบัญชีพนักงาน แล้วลองอีกครั้ง'
                    : 'ตรวจสอบประเภทบัญชี อีเมล และรหัสผ่าน แล้วลองอีกครั้ง',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(RejectSuspendedBackOfficeSession::SESSION_VERSION, $request->user()->back_office_session_version);
        $request->session()->forget('url.intended');

        if ($request->user()->must_change_password) {
            Cookie::unqueue(Auth::guard('web')->getRecallerName());

            return redirect()->route('back-office.password.change');
        }

        return $this->dashboard($request);
    }

    public function dashboard(Request $request): RedirectResponse
    {
        $role = $request->user()->back_office_role;

        abort_if($role === null, 403);

        return redirect()->route($role->dashboardRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $loginRoute = $request->user()->back_office_role?->loginRoute() ?? 'login';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute);
    }
}
