<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireBackOfficePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            $changePasswordUrl = route('back-office.password.change');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'ตั้งรหัสผ่านใหม่ก่อนเข้าใช้งาน',
                    'redirect' => $changePasswordUrl,
                ], 403);
            }

            return redirect($changePasswordUrl);
        }

        return $next($request);
    }
}
