<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectUser(Auth::user());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'    => 'required|string|max:255',
            'password' => 'required|string',
        ], [
            'email.required'    => 'يرجى إدخال البريد الإلكتروني أو اسم المستخدم.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        $loginInput = trim($validated['email']);
        $password = $validated['password'];

        // دعم تسجيل الدخول بالبريد الإلكتروني أو باسم المستخدم (username) مع تعطيل الكوكيز الدائمة
        $attempted = false;
        if (str_contains($loginInput, '@')) {
            $attempted = Auth::attempt(['email' => mb_strtolower($loginInput, 'UTF-8'), 'password' => $password], false);
        } else {
            $attempted = Auth::attempt(['name' => $loginInput, 'password' => $password], false);
            if (!$attempted) {
                $attempted = Auth::attempt(['email' => mb_strtolower($loginInput, 'UTF-8'), 'password' => $password], false);
            }
        }

        if ($attempted) {
            /** @var User $user */
            $user = Auth::user();
            $user->load('role');

            if (!empty($user->remember_token)) {
                $user->setRememberToken(null);
                $user->save();
            }

            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $inactiveMsg = $user->isUniversity()
                    ? 'حساب الجامعة موقوف حالياً، يرجى مراجعة مجلس التعليم العالي.'
                    : 'هذا الحساب معطل حالياً من قبل الإدارة.';

                return back()->withErrors(['email' => $inactiveMsg])->withInput($request->only('email'));
            }

            // التحقق من حالة تجميد حساب الجامعة
            if ($user->isUniversity() && $user->card_status === 'frozen') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'حساب الجامعة موقوف حالياً، يرجى مراجعة مجلس التعليم العالي.',
                ])->withInput($request->only('email'));
            }

            // تجديد معرّف الجلسة بعد تسجيل الدخول لمنع ثغرة تثبيت الجلسة
            $request->session()->regenerate();

            AuditLogger::record(
                'login',
                'auth',
                "تسجيل دخول ناجح للحساب ({$user->name} — {$user->roleLabel()}).",
                $user,
                null,
                ['role' => $user->role?->name],
                null,
                null,
                $user
            );

            return $this->redirectUser($user);
        }

        return back()->withErrors([
            'email' => 'البيانات المدخلة غير متطابقة مع سجلاتنا.',
        ])->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            /** @var User $actor */
            $actor = Auth::user();
            AuditLogger::record(
                'logout',
                'auth',
                "تسجيل خروج الحساب ({$actor->name} — {$actor->roleLabel()}).",
                $actor,
                null,
                null,
                null,
                null,
                $actor
            );
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    protected function redirectUser($user)
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isScientificProductionOfficer()) {
            return redirect()->route('admin.scientific_production.index');
        }

        if ($user->isUniversity()) {
            if ($user->needsOnboarding()) {
                return redirect()->route('university.onboarding');
            }
            return redirect()->route('university.dashboard');
        }

        Auth::logout();
        return redirect()->route('login')->withErrors(['email' => 'دور المستخدم غير معروف.']);
    }
}
