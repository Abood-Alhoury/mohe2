<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUniversityOnboardingComplete
{
    /**
     * يُطبّق حصراً على حسابات الجامعات (ولا يُطبّق على حسابات الأدمن نهائياً):
     * 1. التحقق من أن حساب الجامعة فعّال (is_active = true).
     * 2. إذا كان must_change_password = true أو profile_completed_at = null:
     *    يُحوَّل تلقائياً إلى /university/onboarding لإتمام التفعيل الإلزامي.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || !$user->isUniversity()) {
            return $next($request);
        }

        if (!$user->is_active || $user->card_status === 'frozen') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'حساب الجامعة موقوف حالياً، يرجى مراجعة مجلس التعليم العالي.',
            ]);
        }

        if ($user->needsOnboarding()) {
            if (!$request->routeIs('university.onboarding*') && !$request->routeIs('logout')) {
                return redirect()->route('university.onboarding');
            }
        }

        return $next($request);
    }
}
