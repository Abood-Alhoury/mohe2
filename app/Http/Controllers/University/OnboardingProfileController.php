<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class OnboardingProfileController extends Controller
{
    /**
     * تطبيع الأرقام العربية المشرقية وإزالة الفراغات من أرقام الهاتف.
     */
    private function normalizePhone(?string $phone): string
    {
        $raw = trim((string) $phone);
        $latin = str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $raw
        );
        return preg_replace('/[\s\-]+/', '', $latin);
    }

    /**
     * شاشة الإعداد الإلزامي عند أول دخول أو بعد إعادة تعيين كلمة المرور (/university/onboarding)
     */
    public function showOnboarding()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('university');

        if (!$user->needsOnboarding()) {
            return redirect()->route('university.dashboard');
        }

        $needsPasswordChange = (bool) $user->must_change_password;
        $needsProfileCompletion = $user->profile_completed_at === null;

        return view('university.onboarding', compact(
            'user',
            'needsPasswordChange',
            'needsProfileCompletion'
        ));
    }

    /**
     * حفظ بيانات الإعداد الإلزامي وتفعيل الحساب (/university/onboarding)
     */
    public function submitOnboarding(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->needsOnboarding()) {
            return redirect()->route('university.dashboard');
        }

        $needsPasswordChange = (bool) $user->must_change_password;
        $needsProfileCompletion = $user->profile_completed_at === null;

        // تطبيع رقم موبايل المندوب قبل التحقق
        if ($request->has('delegate_phone')) {
            $request->merge([
                'delegate_phone' => $this->normalizePhone($request->input('delegate_phone')),
            ]);
        }
        if ($request->has('landline_phone') && trim((string) $request->input('landline_phone')) !== '') {
            $request->merge([
                'landline_phone' => $this->normalizePhone($request->input('landline_phone')),
            ]);
        }

        $rules = [];
        $messages = [
            'password.required'       => 'يرجى إدخال كلمة المرور الجديدة.',
            'password.min'            => 'كلمة المرور الجديدة يجب أن تتكون من 8 خانات على الأقل.',
            'password.confirmed'      => 'تأكيد كلمة المرور غير مطابق لكلمة المرور الجديدة.',
            'delegate_name.required'  => 'يرجى إدخال اسم المندوب المخوّل لدى مجلس التعليم العالي.',
            'delegate_phone.required' => 'يرجى إدخال رقم موبايل المندوب (واتساب).',
            'delegate_phone.regex'    => 'رقم موبايل المندوب يجب أن يكون رقماً سورياً من 10 خانات يبدأ بـ 09 (مثال: 0944123456).',
            'contact_email.required'  => 'يرجى إدخال البريد الإلكتروني الرسمي للتواصل مع الجامعة.',
            'contact_email.email'     => 'صيغة البريد الإلكتروني الرسمي غير صحيحة.',
        ];

        if ($needsPasswordChange) {
            $rules['password'] = [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pass = (string) $value;
                    if (!preg_match('/[A-Z]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على حرف إنجليزي كبير واحد على الأقل (A-Z).');
                    }
                    if (!preg_match('/[a-z]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على حرف إنجليزي صغير واحد على الأقل (a-z).');
                    }
                    if (!preg_match('/[0-9]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على رقم واحد على الأقل (0-9).');
                    }
                    if (!preg_match('/[^A-Za-z0-9\s]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على رمز خاص واحد على الأقل (مثل @ # $ ! % & *).');
                    }
                },
            ];
        }

        if ($needsProfileCompletion) {
            $rules['delegate_name']      = 'required|string|min:3|max:255';
            $rules['delegate_phone']     = ['required', 'string', 'regex:/^09[0-9]{8}$/'];
            $rules['contact_email']      = 'required|email|max:255';
            $rules['landline_phone']     = 'nullable|string|max:20';
            $rules['university_address'] = 'nullable|string|max:255';
        } else {
            // إذا كان الملف مكتملاً مسبقاً (حالة إعادة تعيين كلمة المرور فقط) نسمح بمراجعة اختيارية دون إلزام مسح
            $rules['delegate_name']      = 'nullable|string|min:3|max:255';
            $rules['delegate_phone']     = ['nullable', 'string', 'regex:/^09[0-9]{8}$/'];
            $rules['contact_email']      = 'nullable|email|max:255';
            $rules['landline_phone']     = 'nullable|string|max:20';
            $rules['university_address'] = 'nullable|string|max:255';
        }

        $validated = $request->validate($rules, $messages);

        if ($needsPasswordChange) {
            if (Hash::check($validated['password'], $user->password)) {
                return back()
                    ->withErrors(['password' => 'لا يمكن إعادة استخدام نفس كلمة المرور المؤقتة؛ يرجى اختيار كلمة مرور جديدة مختلفة.'])
                    ->withInput($request->except(['password', 'password_confirmation']));
            }

            $user->password = Hash::make($validated['password']);
            $user->must_change_password = false;
        }

        if ($needsProfileCompletion) {
            $user->delegate_name      = trim($validated['delegate_name']);
            $user->delegate_phone     = $validated['delegate_phone'];
            $user->contact_email      = mb_strtolower(trim($validated['contact_email']), 'UTF-8');
            $user->landline_phone     = trim((string) ($validated['landline_phone'] ?? '')) ?: null;
            $user->university_address = trim((string) ($validated['university_address'] ?? '')) ?: null;
            $user->profile_completed_at = now();
        } else {
            // حفظ أي تحديث اختياري أدخله المندوب أثناء مراجعة ملفه
            if (!empty($validated['delegate_name'])) {
                $user->delegate_name = trim($validated['delegate_name']);
            }
            if (!empty($validated['delegate_phone'])) {
                $user->delegate_phone = $validated['delegate_phone'];
            }
            if (!empty($validated['contact_email'])) {
                $user->contact_email = mb_strtolower(trim($validated['contact_email']), 'UTF-8');
            }
            if ($request->has('landline_phone')) {
                $user->landline_phone = trim((string) $request->input('landline_phone')) ?: null;
            }
            if ($request->has('university_address')) {
                $user->university_address = trim((string) $request->input('university_address')) ?: null;
            }
        }

        $user->save();

        $uniName = $user->university?->name ?? $user->name;

        return redirect()
            ->route('university.dashboard')
            ->with('success', "أهلاً بكم في بوابة الجامعات ({$uniName})! تم تفعيل الحساب وحفظ إعدادات المندوب بنجاح.");
    }

    /**
     * صفحة «ملف الجامعة والمندوب» لتعديل بيانات التواصل أو تغيير كلمة المرور في أي وقت (/university/profile)
     */
    public function showProfile()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('university');

        return view('university.profile.edit', compact('user'));
    }

    /**
     * حفظ تعديلات ملف الجامعة والمندوب (/university/profile)
     */
    public function updateProfile(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->has('delegate_phone')) {
            $request->merge([
                'delegate_phone' => $this->normalizePhone($request->input('delegate_phone')),
            ]);
        }
        if ($request->has('landline_phone') && trim((string) $request->input('landline_phone')) !== '') {
            $request->merge([
                'landline_phone' => $this->normalizePhone($request->input('landline_phone')),
            ]);
        }

        $validated = $request->validate([
            'delegate_name'      => 'required|string|min:3|max:255',
            'delegate_phone'     => ['required', 'string', 'regex:/^09[0-9]{8}$/'],
            'contact_email'      => 'required|email|max:255',
            'landline_phone'     => 'nullable|string|max:20',
            'university_address' => 'nullable|string|max:255',
        ], [
            'delegate_name.required'  => 'يرجى إدخال اسم المندوب المخوّل.',
            'delegate_phone.required' => 'يرجى إدخال رقم موبايل المندوب (واتساب).',
            'delegate_phone.regex'    => 'رقم موبايل المندوب يجب أن يكون رقماً سورياً من 10 خانات يبدأ بـ 09.',
            'contact_email.required'  => 'يرجى إدخال البريد الإلكتروني الرسمي للجامعة.',
            'contact_email.email'     => 'صيغة البريد الإلكتروني غير صحيحة.',
        ]);

        $user->delegate_name      = trim($validated['delegate_name']);
        $user->delegate_phone     = $validated['delegate_phone'];
        $user->contact_email      = mb_strtolower(trim($validated['contact_email']), 'UTF-8');
        $user->landline_phone     = trim((string) ($validated['landline_phone'] ?? '')) ?: null;
        $user->university_address = trim((string) ($validated['university_address'] ?? '')) ?: null;
        if ($user->profile_completed_at === null) {
            $user->profile_completed_at = now();
        }
        $user->save();

        return redirect()
            ->route('university.profile.edit')
            ->with('success', 'تم تحديث بيانات ملف الجامعة والمندوب بنجاح.');
    }

    /**
     * تغيير كلمة المرور من داخل صفحة ملف الجامعة (/university/profile/password)
     */
    public function updatePassword(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password'         => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pass = (string) $value;
                    if (!preg_match('/[A-Z]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على حرف إنجليزي كبير واحد على الأقل (A-Z).');
                    }
                    if (!preg_match('/[a-z]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على حرف إنجليزي صغير واحد على الأقل (a-z).');
                    }
                    if (!preg_match('/[0-9]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على رقم واحد على الأقل (0-9).');
                    }
                    if (!preg_match('/[^A-Za-z0-9\s]/', $pass)) {
                        $fail('كلمة المرور يجب أن تحتوي على رمز خاص واحد على الأقل (مثل @ # $ ! % & *).');
                    }
                },
            ],
        ], [
            'current_password.required' => 'يرجى إدخال كلمة المرور الحالية.',
            'password.required'         => 'يرجى إدخال كلمة المرور الجديدة.',
            'password.min'              => 'كلمة المرور الجديدة يجب أن تكون 8 خانات على الأقل.',
            'password.confirmed'        => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'كلمة المرور الجديدة يجب أن تختلف عن كلمة المرور الحالية.']);
        }

        $user->password = Hash::make($validated['password']);
        $user->must_change_password = false;
        $user->save();

        return redirect()
            ->route('university.profile.edit')
            ->with('success', 'تم تحديث كلمة المرور بنجاح.');
    }
}
