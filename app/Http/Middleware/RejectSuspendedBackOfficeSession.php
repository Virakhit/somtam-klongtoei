<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RejectSuspendedBackOfficeSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user instanceof User || ! $user->isBackOfficeSuspended()) {
            return $next($request);
        }

        $guard->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'บัญชีนี้ถูกระงับการใช้งาน'], 401);
        }

        return redirect()->route($user->back_office_role?->loginRoute() ?? 'login');
    }
}
