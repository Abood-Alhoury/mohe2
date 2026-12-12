<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\LookupUniversity;
use App\Models\LookupCountry;
use App\Models\LookupEducationLevel;
use App\Models\SiteSetting;
use App\Services\TransactionFormConfigService;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'officials');

        $admins = User::with('role')
            ->where(function ($q) {
                $q->whereHas('role', function ($rq) {
                    $rq->whereIn('name', ['admin', 'scientific_production']);
                })->orWhere('role_id', 1)->orWhereNull('role_id');
            })
            ->orderBy('role_id')
            ->orderByDesc('id')
            ->get();

        $uniSearch = trim((string) $request->query('uni_search', ''));
        $uniProfileStatus = trim((string) $request->query('profile_status', ''));
        $uniAccountStatus = trim((string) $request->query('account_status', ''));

        $uniQuery = User::with(['university', 'role'])
            ->where(function ($q) {
                $q->where('role_id', 2)
                  ->orWhereHas('role', fn ($rq) => $rq->where('name', 'university'));
            })
            ->where('role_id', '!=', 1);

        if ($uniSearch !== '') {
            $uniQuery->where(function ($q) use ($uniSearch) {
                $q->where('name', 'like', "%{$uniSearch}%")
                  ->orWhere('email', 'like', "%{$uniSearch}%")
                  ->orWhere('delegate_name', 'like', "%{$uniSearch}%")
                  ->orWhere('delegate_phone', 'like', "%{$uniSearch}%")
                  ->orWhere('contact_email', 'like', "%{$uniSearch}%")
                  ->orWhereHas('university', fn ($uq) => $uq->where('name', 'like', "%{$uniSearch}%"));
            });
        }

        if ($uniProfileStatus === 'completed') {
            $uniQuery->whereNotNull('profile_completed_at')
                     ->where('must_change_password', false);
        } elseif ($uniProfileStatus === 'pending') {
            $uniQuery->where(function ($q) {
                $q->whereNull('profile_completed_at')
                  ->orWhere('must_change_password', true);
            });
        }

        if ($uniAccountStatus === 'active') {
            $uniQuery->where('is_active', true);
        } elseif ($uniAccountStatus === 'inactive') {
            $uniQuery->where('is_active', false);
        }

        $universityAccounts = $uniQuery
            ->orderByDesc('is_active')
            ->orderByRaw('CASE WHEN profile_completed_at IS NULL OR must_change_password = 1 THEN 0 ELSE 1 END')
            ->orderByDesc('id')
            ->get();

        $universities = LookupUniversity::syrianAll()->load('country');
        $privateUniversities = LookupUniversity::syrianPrivate();
        $publicUniversities  = LookupUniversity::syrianPublic();
        $countries = LookupCountry::all();
        $educationLevels = LookupEducationLevel::all();

        $siteLocked = SiteSetting::get('site_locked', '0') === '1';
        $siteNotice = SiteSetting::get('site_notice', '');
        $officials = SiteSetting::officials();
        $decisionFonts = SiteSetting::decisionFonts();
        $selectedFont = SiteSetting::decisionFontConfig();
        $selectedFontKey = $selectedFont['key'];
        $rewardAmount = (int) SiteSetting::get('scientific_production_reward_amount', 300000);
        $themeMode = SiteSetting::themeMode();
        $themeCatalog = SiteSetting::themeCatalog();

        $txTracks = TransactionFormConfigService::tracks();
        $selectedTxTrack = trim((string) $request->query('track', 'syrian_masters_applied'));
        if (!TransactionFormConfigService::isValidTrack($selectedTxTrack)) {
            $selectedTxTrack = 'syrian_masters_applied';
        }
        $txConfig = TransactionFormConfigService::getConfig($selectedTxTrack);
        $customFieldTypes = TransactionFormConfigService::CUSTOM_FIELD_TYPES;

        $dbGeminiKey = trim((string) SiteSetting::get('gemini_api_key', ''));
        $envGeminiKey = trim((string) (config('services.gemini.api_key') ?: config('services.gemini.key', '')));
        $activeGeminiKey = $dbGeminiKey !== '' ? $dbGeminiKey : $envGeminiKey;
        $geminiKeySource = $dbGeminiKey !== '' ? 'settings' : ($envGeminiKey !== '' ? 'env' : 'none');
        $geminiKeyMasked = $activeGeminiKey !== ''
            ? (substr($activeGeminiKey, 0, 6) . str_repeat('•', max(6, strlen($activeGeminiKey) - 10)) . substr($activeGeminiKey, -4))
            : '';

        return view('admin.settings.index', compact(
            'activeTab',
            'admins',
            'universityAccounts',
            'universities',
            'privateUniversities',
            'publicUniversities',
            'uniSearch',
            'uniProfileStatus',
            'uniAccountStatus',
            'countries',
            'educationLevels',
            'siteLocked',
            'siteNotice',
            'officials',
            'decisionFonts',
            'selectedFont',
            'selectedFontKey',
            'rewardAmount',
            'themeMode',
            'themeCatalog',
            'txTracks',
            'selectedTxTrack',
            'txConfig',
            'customFieldTypes',
            'dbGeminiKey',
            'geminiKeySource',
            'geminiKeyMasked'
        ));
    }

    /**
     * تحديث مفتاح Gemini API المستخدم في ترشيح محكمي الإنتاج العلمي عبر الذكاء الاصطناعي
     */
    public function updateGeminiKey(Request $request)
    {
        if ($request->boolean('clear_custom_key')) {
            SiteSetting::where('key', 'gemini_api_key')->delete();
            return redirect()->route('admin.settings', ['tab' => 'ai_settings'])
                ->with('success', 'تمت إزالة المفتاح المخصص والعودة إلى المفتاح الافتراضي في ملف البيئة (.env).');
        }

        $validated = $request->validate([
            'gemini_api_key' => 'required|string|min:15|max:255',
        ], [
            'gemini_api_key.required' => 'يرجى إدخال مفتاح Gemini API صالح.',
            'gemini_api_key.min'      => 'مفتاح Gemini API يبدو قصيراً جداً، يرجى التحقق منه.',
        ]);

        SiteSetting::set('gemini_api_key', trim($validated['gemini_api_key']));

        return redirect()->route('admin.settings', ['tab' => 'ai_settings'])
            ->with('success', 'تم حفظ وتفعيل مفتاح Gemini API الجديد بنجاح لعمليات ترشيح المقيمين.');
    }

    /**
     * تبديل السمة اللونية العامة للنظام (الأزرق الملكي <-> الأخضر الحكومي)
     */
    public function updateTheme(Request $request)
    {
        $validated = $request->validate([
            'site_color_theme' => 'required|in:' . SiteSetting::SITE_THEME_BLUE . ',' . SiteSetting::SITE_THEME_GREEN,
        ]);

        SiteSetting::set('site_color_theme', $validated['site_color_theme']);

        $label = $validated['site_color_theme'] === SiteSetting::SITE_THEME_GREEN
            ? 'الأخضر الحكومي والذهبي والأبيض'
            : 'الأزرق الملكي والذهبي والأبيض';

        return back()->with('success', 'تم اعتماد النظام اللوني العام للموقع (' . $label . ') وتطبيقه على كافة الصفحات.');
    }

    // Tab 0: Unified Officials, Decision Fonts & Details Settings
    public function updateOfficialsAndDecisions(Request $request)
    {
        $validFontKeys = array_keys(SiteSetting::decisionFonts());

        $validated = $request->validate([
            'higher_ed_secretary_title' => 'required|string|max:150',
            'higher_ed_secretary_name' => 'required|string|max:150',
            'equivalence_director_title' => 'required|string|max:150',
            'equivalence_director_name' => 'required|string|max:150',
            'equivalence_committee_chair_title' => 'required|string|max:180',
            'equivalence_committee_chair_subtitle' => 'nullable|string|max:180',
            'equivalence_committee_chair_name' => 'required|string|max:150',
            'higher_ed_minister_title' => 'required|string|max:180',
            'higher_ed_minister_name' => 'nullable|string|max:150',
            'decision_font_family' => 'required|in:' . implode(',', $validFontKeys),
            'decision_country_header_ar' => 'required|string|max:150',
            'decision_council_header_ar' => 'required|string|max:150',
            'decision_committee_header_ar' => 'required|string|max:180',
            'decision_country_header_en' => 'required|string|max:150',
            'decision_council_header_en' => 'required|string|max:150',
            'scientific_production_reward_amount' => 'required|numeric|min:0|max:50000000',
        ]);

        $textKeys = [
            'higher_ed_secretary_title',
            'higher_ed_secretary_name',
            'equivalence_director_title',
            'equivalence_director_name',
            'equivalence_committee_chair_title',
            'equivalence_committee_chair_name',
            'higher_ed_minister_title',
            'decision_font_family',
            'decision_country_header_ar',
            'decision_council_header_ar',
            'decision_committee_header_ar',
            'decision_country_header_en',
            'decision_council_header_en',
        ];

        foreach ($textKeys as $k) {
            SiteSetting::set($k, trim((string) $validated[$k]));
        }

        SiteSetting::set('equivalence_committee_chair_subtitle', trim((string) ($validated['equivalence_committee_chair_subtitle'] ?? '')));
        SiteSetting::set('higher_ed_minister_name', trim((string) ($validated['higher_ed_minister_name'] ?? '')));
        SiteSetting::set('decision_include_minister_signature', $request->has('decision_include_minister_signature') ? '1' : '0');
        SiteSetting::set('scientific_production_reward_amount', (string) ((int) $validated['scientific_production_reward_amount']));

        return redirect()->route('admin.settings', ['tab' => 'officials'])
            ->with('success', 'تم حفظ إعدادات المسؤولين ونوع الخط وتفاصيل القرارات بنجاح وسيتم تطبيقها فوراً في كافة القرارات والمطبوعات.');
    }

    // Tab: Dynamic Transaction Settings (Fields, Custom Text Fields, Attachments Sizes, AI Sources)
    public function updateTransactionConfig(Request $request, string $track)
    {
        if (!TransactionFormConfigService::isValidTrack($track)) {
            return redirect()->route('admin.settings', ['tab' => 'transactions'])
                ->with('error', 'نوع المعاملة المحدد غير صالح.');
        }

        $saved = TransactionFormConfigService::saveConfig($track, $request->all());
        $label = $saved['meta']['label'] ?? $track;

        return redirect()
            ->route('admin.settings', ['tab' => 'transactions', 'track' => $track])
            ->with('success', "تم حفظ إعدادات معاملة ({$label}) بنجاح وسيتم تطبيقها فوراً في نماذج التقديم والتدقيق.");
    }

    public function resetTransactionConfig(string $track)
    {
        if (!TransactionFormConfigService::isValidTrack($track)) {
            return redirect()->route('admin.settings', ['tab' => 'transactions'])
                ->with('error', 'نوع المعاملة المحدد غير صالح.');
        }

        TransactionFormConfigService::resetConfig($track);
        $label = TransactionFormConfigService::TRACKS[$track]['label'] ?? $track;

        return redirect()
            ->route('admin.settings', ['tab' => 'transactions', 'track' => $track])
            ->with('success', "تمت استعادة الإعدادات الافتراضية المعتمدة لمعاملة ({$label}).");
    }

    // Tab 1: Add Council Staff (Admin with Full Permissions OR Scientific Production Officer)
    public function storeAdmin(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|string|max:255|unique:users,email',
            'password'  => 'required|string|min:6',
            'role_name' => 'nullable|in:admin,scientific_production',
        ]);

        $roleName = $request->input('role_name', 'admin');
        $role = Role::firstOrCreate(['name' => $roleName]);

        User::create([
            'role_id'   => $role->id,
            'name'      => trim((string) $request->name),
            'email'     => mb_strtolower(trim((string) $request->email), 'UTF-8'),
            'password'  => Hash::make($request->password),
            'is_active' => true,
        ]);

        $roleLabel = $roleName === 'scientific_production'
            ? 'موظف قسم الإنتاج العلمي (صلاحيات الإنتاج العلمي فقط)'
            : 'مدير نظام (صلاحيات كاملة)';

        return redirect()->route('admin.settings', ['tab' => 'add_admin'])
            ->with('success', "تمت إضافة حساب ({$roleLabel}) بنجاح، وستُسجّل كافة عملياته تلقائياً في سجل العمليات.");
    }

    public function toggleStaffActive($id)
    {
        if ((int) $id === (int) auth()->id()) {
            return back()->with('error', 'لا يمكن إيقاف الحساب المسجل دخوله حالياً.');
        }

        $user = User::with('role')->findOrFail($id);
        $user->is_active = !$user->is_active;
        if (!$user->is_active) {
            $user->remember_token = null;
        }
        $user->save();

        return redirect()->route('admin.settings', ['tab' => 'add_admin'])
            ->with('success', $user->is_active ? "تم تفعيل حساب ({$user->name}) بنجاح." : "تم إيقاف حساب ({$user->name}) بنجاح.");
    }

    // Tab 2: Add University (السورية فقط: حكومية / خاصة)
    public function storeUniversity(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:حكومية,خاصة',
            'governorate' => 'nullable|string|max:100',
        ]);

        LookupUniversity::create([
            'name'        => trim($request->name),
            'country_id'  => LookupUniversity::SYRIA_COUNTRY_ID,
            'type'        => $request->type,
            'governorate' => $request->filled('governorate') ? trim($request->governorate) : null,
        ]);

        return redirect()->route('admin.settings', ['tab' => 'add_university'])->with('success', 'تمت إضافة الجامعة السورية بنجاح إلى الدليل المعتمد');
    }

    // Tab 3: University Account (Add, Freeze, Yellow Card, Activate)
    public function storeUniAccount(Request $request)
    {
        $request->validate([
            'university_id' => 'required|exists:lookup_universities,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $uniRole = Role::firstOrCreate(['name' => 'university']);

        User::create([
            'role_id'              => $uniRole->id,
            'university_id'        => $request->university_id,
            'name'                 => $request->name,
            'email'                => $request->email,
            'password'             => Hash::make($request->password),
            'is_active'            => true,
            'card_status'          => 'normal',
            'must_change_password' => true,
            'profile_completed_at' => null,
        ]);

        return redirect()->route('admin.settings', ['tab' => 'uni_accounts'])->with('success', 'تمت إضافة حساب جامعة جديد بنجاح');
    }

    public function updateUniStatus(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $status = $request->input('status'); // 'normal' (فعّال) أو 'frozen' (موقوف) فقط — بدون بطاقة صفراء أو حمراء

        if (in_array($status, ['normal', 'frozen'], true)) {
            $user->is_active = ($status === 'normal');
            $user->card_status = $status;
            if (!$user->is_active) {
                $user->remember_token = null;
            }
            $user->save();
        }

        return redirect()->route('admin.settings', ['tab' => 'uni_accounts'])
            ->with('success', $user->is_active ? 'تم تفعيل حساب الجامعة بنجاح.' : 'تم إيقاف حساب الجامعة بنجاح.');
    }

    // Tab 4: Add Country
    public function storeCountry(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        LookupCountry::create([
            'name' => $request->name,
        ]);

        return redirect()->route('admin.settings', ['tab' => 'add_country'])->with('success', 'تمت إضافة الدولة بنجاح');
    }

    // Tab 5: Add Education Level
    public function storeEducationLevel(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        LookupEducationLevel::create([
            'name' => $request->name,
        ]);

        return redirect()->route('admin.settings', ['tab' => 'add_level'])->with('success', 'تمت إضافة المرتبة العلمية بنجاح');
    }

    // Tab 6: Site Lock Toggle
    public function toggleSiteLock(Request $request)
    {
        $locked = $request->has('site_locked') ? '1' : '0';
        SiteSetting::set('site_locked', $locked);
        SiteSetting::set('site_notice', $request->input('site_notice', ''));

        return redirect()->route('admin.settings', ['tab' => 'site_lock'])->with('success', 'تم حفظ إعدادات إغلاق/تفعيل الموقع بنجاح');
    }

    // Delete item helper
    public function deleteUser($id)
    {
        if ((int) $id === (int) auth()->id()) {
            return back()->with('error', 'لا يمكن حذف حساب المستخدم المسجل دخوله حالياً.');
        }

        User::findOrFail($id)->delete();
        return back()->with('success', 'تم حذف الحساب بنجاح');
    }

    public function deleteUniversity($id)
    {
        LookupUniversity::findOrFail($id)->delete();
        return back()->with('success', 'تم حذف الجامعة بنجاح');
    }

    public function deleteCountry($id)
    {
        LookupCountry::findOrFail($id)->delete();
        return back()->with('success', 'تم حذف الدولة بنجاح');
    }

    public function deleteEducationLevel($id)
    {
        LookupEducationLevel::findOrFail($id)->delete();
        return back()->with('success', 'تم حذف المرتبة العلمية بنجاح');
    }
}
