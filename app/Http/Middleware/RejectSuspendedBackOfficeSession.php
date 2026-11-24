<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RejectSuspendedBackOfficeSession
{
    public const SESSION_VERSION = 'back_office_session_version';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $suspended = $user->isBackOfficeSuspended();
        if (! $suspended) {
            $version = $user->back_office_session_version;

            if ($guard->viaRemember()) {
                $request->session()->put(self::SESSION_VERSION, $version);
            }

            if ($user->back_office_role === null || $request->session()->get(self::SESSION_VERSION) === $version) {
                return $next($request);
            }
        }

        $guard->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $suspended ? 'บัญชีนี้ถูกระงับการใช้งาน' : 'กรุณาเข้าสู่ระบบอีกครั้ง'], 401);
        }

        return redirect()->route($user->back_office_role?->loginRoute() ?? 'login');
    }
}
