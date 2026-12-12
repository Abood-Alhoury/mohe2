<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\ApplicationMessage;
use App\Models\LookupCountry;
use App\Models\SiteSetting;
use App\Services\CandidateEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EligibilityPortalController extends Controller
{
    public function __construct(private readonly CandidateEligibilityService $eligibility)
    {
    }

    private function getUnreadNotifications()
    {
        $uniId = Auth::user()->university_id;
        return ApplicationMessage::with('application.candidate')
            ->whereHas('application', fn ($q) => $q->where('work_university_id', $uniId))
            ->where('sender_id', '!=', Auth::id())
            ->where('is_read', false)
            ->latest()
            ->take(8)
            ->get();
    }

    private function checkSiteLock()
    {
        if (SiteSetting::get('site_locked', '0') === '1') {
            $notice = SiteSetting::get('site_notice', 'تقديم الطلبات الجديدة مغلق حالياً لجميع الجامعات بقرار من مجلس التعليم العالي.');
            return redirect()->route('university.dashboard')
                ->with('error', '🔒 عذراً! ' . $notice . ' (يمكنك تصفح البيانات والمعاملات والمراسلة فقط).');
        }
        return null;
    }

    /**
     * شاشة بوابة الفحص والتوجيه الذكي الإلزامية (/university/apply)
     */
    public function index(Request $request)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $countries = LookupCountry::orderByRaw("CASE WHEN id = 1 OR name = 'سوريا' THEN 0 ELSE 1 END, name ASC")->get();
        $syriaId = LookupCountry::where('id', 1)->value('id')
            ?? LookupCountry::where('name', 'سوريا')->value('id')
            ?? 1;

        $notifications = $this->getUnreadNotifications();

        // إذا أعيد توجيه المستخدم مع نتيجة فحص محفوظة في الجلسة وطلب استعراضها (مثلاً بعد إلغاء طلب سابق)
        $result = null;
        $formInput = [
            'nationality_id' => (int) old('nationality_id', $syriaId),
            'id_number'      => (string) old('id_number', ''),
            'full_name'      => (string) old('full_name', ''),
        ];

        if ($request->boolean('recheck')) {
            $sess = $this->eligibility->getValidScreeningSession($request, (int) Auth::user()->university_id);
            if ($sess) {
                $formInput = [
                    'nationality_id' => (int) $sess['nationality_id'],
                    'id_number'      => (string) $sess['national_id'],
                    'full_name'      => (string) $sess['full_name'],
                ];
                $result = $this->eligibility->evaluate(
                    $formInput['nationality_id'],
                    $formInput['id_number'],
                    $formInput['full_name'],
                    (int) Auth::user()->university_id
                );
                if (!empty($result['valid'])) {
                    $this->eligibility->storeScreeningSession($request, $result);
                }
            }
        }

        return view('university.apply.portal', compact(
            'countries',
            'syriaId',
            'notifications',
            'result',
            'formInput'
        ));
    }

    /**
     * تنفيذ فحص المرشح (POST /university/apply/check) وتحديد المسار المسموح.
     */
    public function check(Request $request)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $request->validate([
            'nationality_id' => 'required|integer|exists:lookup_countries,id',
            'id_number'      => 'required|string|max:40',
            'full_name'      => 'required|string|min:4|max:255',
        ], [
            'nationality_id.required' => 'يرجى اختيار جنسية المرشح.',
            'id_number.required'      => 'يرجى إدخال الرقم الوطني أو رقم جواز السفر.',
            'full_name.required'      => 'يرجى إدخال الاسم الثلاثي الكامل للمرشح.',
            'full_name.min'           => 'يرجى إدخال الاسم الثلاثي الكامل للمرشح (4 أحرف على الأقل).',
        ]);

        $nationalityId = (int) $request->input('nationality_id');
        $rawId = (string) $request->input('id_number');
        $fullName = trim((string) $request->input('full_name'));
        $uniId = (int) Auth::user()->university_id;

        $result = $this->eligibility->evaluate($nationalityId, $rawId, $fullName, $uniId);

        if (empty($result['valid'])) {
            return back()
                ->withErrors(['id_number' => $result['error'] ?? 'بيانات الفحص غير صالحة.'])
                ->withInput();
        }

        $this->eligibility->storeScreeningSession($request, $result);

        $countries = LookupCountry::orderByRaw("CASE WHEN id = 1 OR name = 'سوريا' THEN 0 ELSE 1 END, name ASC")->get();
        $syriaId = LookupCountry::where('id', 1)->value('id')
            ?? LookupCountry::where('name', 'سوريا')->value('id')
            ?? 1;
        $notifications = $this->getUnreadNotifications();

        $formInput = [
            'nationality_id' => $nationalityId,
            'id_number'      => $result['national_id'],
            'full_name'      => $result['entered_name'],
        ];

        return view('university.apply.portal', compact(
            'countries',
            'syriaId',
            'notifications',
            'result',
            'formInput'
        ));
    }

    /**
     * توجيه آمن لفتح أحد نماذج «الطلب الجديد» بعد التحقق الصارم من الجلسة والخدمة.
     */
    public function startNew(Request $request, string $serviceCode)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $uniId = (int) Auth::user()->university_id;
        $guard = $this->eligibility->verifyNewApplicationAccess($request, $serviceCode, $uniId, false);
        if (!$guard['ok']) {
            return redirect()->route('university.apply.portal')
                ->with('error', $guard['error']);
        }

        $info = CandidateEligibilityService::serviceInfo($serviceCode);
        if (empty($info['route'])) {
            return redirect()->route('university.apply.portal')
                ->with('error', 'هذا المسار غير متاح ضمن الطلب الجديد.');
        }

        return redirect()->route($info['route']);
    }
}
