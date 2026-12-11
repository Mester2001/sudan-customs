<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * إذا أوقف المدير حساباً وصاحبه مسجّل دخوله، يُخرَج عند أول طلب تالٍ
 * (لا ننتظر انتهاء الجلسة).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'حسابك غير مفعّل. تواصل مع مدير النظام.']);
        }

        return $next($request);
    }
}
