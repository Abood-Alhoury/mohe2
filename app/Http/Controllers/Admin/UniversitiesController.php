<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LookupUniversity;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UniversitiesController extends Controller
{
    private function baseUniversityAccountsQuery()
    {
        return User::with(['university', 'role'])
            ->where(function ($q) {
                $q->where('role_id', 2)
                  ->orWhereHas('role', fn ($rq) => $rq->where('name', 'university'));
            })
            ->where('role_id', '!=', 1);
    }

    /**
     * إعادة التوجيه التلقائي إلى تبويب حسابات الجامعات الموحّد داخل الإعدادات.
     */
    public function index(Request $request)
    {
        return redirect()->route('admin.settings', array_filter([
            'tab'            => 'uni_accounts',
            'uni_search'     => trim((string) $request->query('search', $request->query('uni_search', ''))),
            'profile_status' => trim((string) $request->query('profile_status', '')),
            'account_status' => trim((string) $request->query('account_status', '')),
        ]));
    }

    /**
     * نقطة نهاية JSON للبحث والتصفية اللحظية في قائمة حسابات الجامعات بدون إعادة تحميل الصفحة.
     */
    public function searchJson(Request $request)
    {
        $q = trim((string) $request->query('q', $request->query('uni_search', '')));
        $profileStatus = trim((string) $request->query('profile_status', ''));
        $accountStatus = trim((string) $request->query('account_status', ''));

        $query = $this->baseUniversityAccountsQuery();

        if ($profileStatus === 'completed') {
            $query->whereNotNull('profile_completed_at')
                  ->where('must_change_password', false);
        } elseif ($profileStatus === 'pending') {
            $query->where(function ($sub) {
                $sub->whereNull('profile_completed_at')
                    ->orWhere('must_change_password', true);
            });
        }

        if ($accountStatus === 'active') {
            $query->where('is_active', true);
        } elseif ($accountStatus === 'inactive') {
            $query->where('is_active', false);
        }

        $accounts = $query
            ->orderByDesc('is_active')
            ->orderByRaw('CASE WHEN profile_completed_at IS NULL OR must_change_password = 1 THEN 0 ELSE 1 END')
            ->orderByDesc('id')
            ->get();

        // مطابقة ذكية تدعم توحيد الألف والتاء المربوطة والأرقام المشرقية
        if ($q !== '') {
            $norm = static function (?string $txt): string {
                $s = mb_strtolower(trim((string) $txt), 'UTF-8');
                $s = str_replace(
                    ['أ', 'إ', 'آ', 'ة', 'ى', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
                    ['ا', 'ا', 'ا', 'ه', 'ي', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
                    $s
                );
                return $s;
            };
            $needle = $norm($q);

            $accounts = $accounts->filter(function (User $u) use ($norm, $needle) {
                $haystack = implode(' ', [
                    $norm($u->university?->name),
                    $norm($u->name),
                    $norm($u->email),
                    $norm($u->delegate_name),
                    $norm($u->delegate_phone),
                    $norm($u->contact_email),
                    $norm($u->landline_phone),
                    $norm($u->university_address),
                ]);
                return str_contains($haystack, $needle);
            })->values();
        }

        $items = $accounts->map(function (User $u) {
            return [
                'id'                   => $u->id,
                'university_id'        => $u->university_id,
                'university_name'      => $u->university?->name ?? 'غير مربوطة بدليل الجامعات',
                'university_address'   => $u->university_address ?? '',
                'name'                 => $u->name,
                'email'                => $u->email,
                'delegate_name'        => $u->delegate_name ?? '',
                'delegate_phone'       => $u->delegate_phone ?? '',
                'whatsapp_url'         => $u->whatsapp_url ?? '',
                'contact_email'        => $u->contact_email ?? '',
                'landline_phone'       => $u->landline_phone ?? '',
                'is_completed'         => $u->isProfileCompleted(),
                'must_change_password' => (bool) $u->must_change_password,
                'profile_completed_at' => optional($u->profile_completed_at)->format('Y/m/d H:i') ?? '',
                'is_active'            => (bool) $u->is_active,
                'update_url'           => route('admin.universities.update', $u->id),
                'reset_url'            => route('admin.universities.reset_password', $u->id),
                'toggle_url'           => route('admin.universities.toggle_active', $u->id),
                'delete_url'           => route('admin.settings.delete_user', $u->id),
            ];
        })->values();

        return response()->json([
            'count' => $items->count(),
            'items' => $items,
        ]);
    }

    /**
     * إنشاء حساب جامعة جديد مع توليد كلمة مرور مؤقتة تلقائياً وإلزام التفعيل الأول.
     */
    public function store(Request $request)
    {
        $request->validate([
            'university_id'          => 'nullable|exists:lookup_universities,id',
            'custom_university_name' => 'nullable|string|max:255',
            'login_username'         => 'required|string|min:3|max:120',
            'delegate_name'          => 'nullable|string|max:255',
            'delegate_phone'         => ['nullable', 'string', 'max:20'],
            'contact_email'          => 'nullable|email|max:255',
        ], [
            'login_username.required' => 'يرجى إدخال اسم المستخدم أو البريد الإلكتروني لتسجيل الدخول.',
            'login_username.min'      => 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل.',
            'contact_email.email'     => 'صيغة البريد الإلكتروني الرسمي غير صحيحة.',
        ]);

        // تحديد الجامعة (من الدليل المعتمد أو إنشاء جامعة جديدة إن أُدخل اسم مخصص)
        $university = null;
        if ($request->filled('university_id')) {
            $university = LookupUniversity::findOrFail($request->input('university_id'));
        } elseif ($request->filled('custom_university_name')) {
            $customName = trim((string) $request->input('custom_university_name'));
            $university = LookupUniversity::firstOrCreate(
                [
                    'name'       => $customName,
                    'country_id' => LookupUniversity::SYRIA_COUNTRY_ID,
                ],
                [
                    'type' => LookupUniversity::TYPE_PRIVATE,
                ]
            );
        } else {
            return back()
                ->withErrors(['university_id' => 'يرجى اختيار الجامعة من القائمة المعتمدة أو إدخال اسم جامعة جديدة.'])
                ->withInput();
        }

        // معالجة اسم المستخدم / البريد الإلكتروني للدخول بمرونة كاملة
        $rawLogin = trim((string) $request->input('login_username'));
        if (str_contains($rawLogin, '@')) {
            $email = mb_strtolower($rawLogin, 'UTF-8');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['login_username' => 'صيغة البريد الإلكتروني غير صالحة.'])->withInput();
            }
            $username = Str::before($email, '@');
        } else {
            $username = preg_replace('/\s+/u', '_', $rawLogin);
            $emailSlug = preg_replace('/[^a-zA-Z0-9._-]/', '', strtolower($username));
            if ($emailSlug === '') {
                $emailSlug = 'uni_' . $university->id . '_' . random_int(100, 999);
            }
            $email = $emailSlug . '@mohe.gov.sy';
            $suffix = 1;
            while (User::where('email', $email)->exists()) {
                $email = $emailSlug . $suffix . '@mohe.gov.sy';
                $suffix++;
            }
        }

        if (User::where('email', $email)->exists()) {
            return back()->withErrors(['login_username' => 'البريد الإلكتروني / اسم المستخدم مستخدم مسبقاً لحساب آخر.'])->withInput();
        }
        if (User::where('name', $username)->exists()) {
            return back()->withErrors(['login_username' => 'اسم المستخدم (' . $username . ') مستخدم مسبقاً، يرجى اختيار اسم مختلف.'])->withInput();
        }

        $uniRole = Role::firstOrCreate(['name' => 'university']);
        $tempPassword = User::generateTemporaryPassword();

        $user = User::create([
            'role_id'              => $uniRole->id,
            'university_id'        => $university->id,
            'name'                 => $username,
            'email'                => $email,
            'password'             => Hash::make($tempPassword),
            'delegate_name'        => trim((string) $request->input('delegate_name', '')) ?: null,
            'delegate_phone'       => trim((string) $request->input('delegate_phone', '')) ?: null,
            'contact_email'        => trim((string) $request->input('contact_email', '')) ?: null,
            'is_active'            => true,
            'card_status'          => 'normal',
            'must_change_password' => true,
            'profile_completed_at' => null,
        ]);

        return redirect()
            ->route('admin.settings', ['tab' => 'uni_accounts'])
            ->with('credentials_modal', [
                'mode'            => 'created',
                'university_name' => $university->name,
                'username'        => $user->name,
                'email'           => $user->email,
                'temp_password'   => $tempPassword,
                'portal_url'      => url('/login'),
            ])
            ->with('success', "تم إنشاء حساب ({$university->name}) وتوليد كلمة المرور المؤقتة بنجاح.");
    }

    /**
     * إعادة تعيين كلمة مرور الجامعة من لوحة الأدمن دون مسح بيانات المندوب المكتملة مسبقاً.
     */
    public function resetPassword(Request $request, $id)
    {
        $user = $this->baseUniversityAccountsQuery()->findOrFail($id);
        $tempPassword = User::generateTemporaryPassword();

        $user->password = Hash::make($tempPassword);
        $user->must_change_password = true;
        $user->remember_token = null;
        $user->save();

        $uniName = $user->university?->name ?? $user->name;

        return redirect()
            ->route('admin.settings', ['tab' => 'uni_accounts'])
            ->with('credentials_modal', [
                'mode'            => 'reset',
                'university_name' => $uniName,
                'username'        => $user->name,
                'email'           => $user->email,
                'temp_password'   => $tempPassword,
                'portal_url'      => url('/login'),
            ])
            ->with('success', "تمت إعادة تعيين كلمة المرور لحساب ({$uniName}) بنجاح مع الاحتفاظ ببيانات المندوب.");
    }

    /**
     * تعديل بيانات الجامعة والمندوب وحالة الحساب من لوحة الأدمن.
     */
    public function update(Request $request, $id)
    {
        $user = $this->baseUniversityAccountsQuery()->findOrFail($id);

        $validated = $request->validate([
            'university_id'      => 'required|exists:lookup_universities,id',
            'name'               => ['required', 'string', 'min:3', 'max:120', Rule::unique('users', 'name')->ignore($user->id)],
            'email'              => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'delegate_name'      => 'nullable|string|max:255',
            'delegate_phone'     => ['nullable', 'string', 'max:20', 'regex:/^(09[0-9]{8})?$/'],
            'contact_email'      => 'nullable|email|max:255',
            'landline_phone'     => 'nullable|string|max:20',
            'university_address' => 'nullable|string|max:255',
            'is_active'          => 'nullable|boolean',
        ], [
            'delegate_phone.regex' => 'رقم موبايل المندوب يجب أن يكون رقماً سورياً من 10 خانات يبدأ بـ 09.',
            'email.unique'         => 'بريد الدخول مستخدم لحساب آخر.',
            'name.unique'          => 'اسم المستخدم مستخدم لحساب آخر.',
        ]);

        $isActive = $request->has('is_active') ? (bool) $request->input('is_active') : $user->is_active;

        $user->university_id      = (int) $validated['university_id'];
        $user->name               = trim($validated['name']);
        $user->email              = mb_strtolower(trim($validated['email']), 'UTF-8');
        $user->delegate_name      = trim((string) ($validated['delegate_name'] ?? '')) ?: null;
        $user->delegate_phone     = trim((string) ($validated['delegate_phone'] ?? '')) ?: null;
        $user->contact_email      = trim((string) ($validated['contact_email'] ?? '')) ?: null;
        $user->landline_phone     = trim((string) ($validated['landline_phone'] ?? '')) ?: null;
        $user->university_address = trim((string) ($validated['university_address'] ?? '')) ?: null;
        $user->is_active          = $isActive;
        $user->card_status        = $isActive ? ($user->card_status === 'frozen' ? 'normal' : $user->card_status) : 'frozen';

        if (!$isActive) {
            $user->remember_token = null;
        }

        $user->save();

        return redirect()
            ->route('admin.settings', ['tab' => 'uni_accounts'])
            ->with('success', 'تم تحديث بيانات حساب الجامعة والمندوب بنجاح.');
    }

    /**
     * تفعيل / إيقاف حساب الجامعة بنقرة واحدة.
     */
    public function toggleActive(Request $request, $id)
    {
        $user = $this->baseUniversityAccountsQuery()->findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->card_status = $user->is_active ? 'normal' : 'frozen';
        if (!$user->is_active) {
            $user->remember_token = null;
        }
        $user->save();

        $uniName = $user->university?->name ?? $user->name;
        $msg = $user->is_active
            ? "تم تفعيل حساب ({$uniName}) بنجاح ويمكن للمندوب تسجيل الدخول."
            : "تم إيقاف حساب ({$uniName}) بنجاح ولن يتمكن من الدخول إلى البوابة.";

        return redirect()->route('admin.settings', ['tab' => 'uni_accounts'])->with('success', $msg);
    }
}
