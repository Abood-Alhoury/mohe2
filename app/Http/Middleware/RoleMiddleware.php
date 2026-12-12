<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $user->loadMissing('role');

        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'هذا الحساب موقوف حالياً من قبل الإدارة.']);
        }

        $userRole = $user->role ? $user->role->name : null;

        // مدير النظام يملك أعلى الصلاحيات وله وصول كامل لكافة الأقسام
        if ($userRole === 'admin' || (int) $user->role_id === 1) {
            return $next($request);
        }

        $allowedRoles = [];
        foreach ($roles as $r) {
            foreach (explode('|', $r) as $part) {
                $clean = trim($part);
                if ($clean !== '') {
                    $allowedRoles[] = $clean;
                }
            }
        }

        if ($userRole !== null && in_array($userRole, $allowedRoles, true)) {
            return $next($request);
        }

        if ($userRole === 'scientific_production') {
            return redirect()
                ->route('admin.scientific_production.index')
                ->with('error', 'هذه الصفحة مخصصة لمدير النظام فقط؛ صلاحيات حسابك مقتصرة على قسم الإنتاج العلمي.');
        }

        if ($userRole === 'university') {
            return redirect()->route('university.dashboard');
        }

        Auth::logout();
        return redirect()->route('login')->withErrors(['email' => 'غير مصرح لك بالوصول لهذه الصفحة.']);
    }
}
