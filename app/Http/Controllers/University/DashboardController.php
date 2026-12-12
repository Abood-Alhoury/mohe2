<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Application;
use App\Models\ApplicationMessage;
use App\Models\ApplicationRequestType;
use App\Models\ApplicationStatus;
use App\Models\LookupUniversity;
use App\Models\SiteSetting;
use App\Models\User;
use setasign\Fpdi\Fpdi;
use App\Services\ApplicationDeletionService;
use App\Services\PdfMergerService;
use App\Services\CandidateEligibilityService;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $uniId = $user->university_id;

        if (!$uniId) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'هذا المستخدم ليس مرتبطاً بأي جامعة.']);
        }

        $universityName = $user->university ? $user->university->name : 'الجامعة';

        $totalApps = Application::where('work_university_id', $uniId)
            ->whereNotIn('status', ['مسودة', 'ملغى'])
            ->excludeTransferredOut()
            ->count();

        // استعلام تجميعي واحد لحالات الجامعة بدل 3 استعلامات COUNT منفصلة
        $uniStatusRows = DB::table('applications')
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->where('work_university_id', $uniId)
            ->groupBy('status')
            ->get();

        $uniStatusCounts = [];
        foreach ($uniStatusRows as $row) {
            $name = is_numeric($row->status)
                ? (ApplicationStatus::nameById((int) $row->status) ?? (string) $row->status)
                : (string) $row->status;
            $uniStatusCounts[$name] = ($uniStatusCounts[$name] ?? 0) + (int) $row->cnt;
        }

        $underStudyCount = $uniStatusCounts['تحت التدقيق الأولي'] ?? 0;
        $suspendedCount  = ($uniStatusCounts['معلق'] ?? 0)
            + ($uniStatusCounts['بانتظار الوثائق'] ?? 0)
            + ($uniStatusCounts['مواضيع اللجنة العامة (معلق)'] ?? 0);
        $draftsCount     = $uniStatusCounts['مسودة'] ?? 0;
        
        $archivedStatuses = ['تم الصدور', 8, '8', 'موافقة'];

        $approvedCount = Application::where('work_university_id', $uniId)
            ->where('status', '!=', 'ملغى')
            ->excludeTransferredOut()
            ->where(function ($q) {
                $q->whereIn('status', ['تم الصدور', 8, '8', 'موافقة'])
                  ->orWhereHas('decisions');
            })
            ->count();

        $draftApplications = Application::where('work_university_id', $uniId)
            ->where('status', 'مسودة')
            ->with(['candidate', 'educations.attachments'])
            ->latest()
            ->get();

        // Operational/Interactive applications only (exclude drafts, cancelled, and finalized/archived applications)
        $query = Application::where('work_university_id', $uniId)
            ->whereNotIn('status', array_merge(['مسودة', 1, '1', 'ملغى'], $archivedStatuses))
            ->whereDoesntHave('decisions')
            ->with(['candidate', 'latestDecision', 'parentApplication.workUniversity', 'educations.level', 'educations.country', 'educations.university', 'educations.attachments.attachmentType']);

        $isSearch = $request->filled('search');
        if ($isSearch) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('application_no', 'like', "%{$search}%")
                  ->orWhere('work_faculty', 'like', "%{$search}%")
                  ->orWhere('work_department', 'like', "%{$search}%")
                  ->orWhereHas('candidate', function($cq) use ($search) {
                      $cq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%");
                  });
            });
        }

        $recentApplications = $isSearch ? $query->latest()->take(50)->get() : $query->latest()->take(15)->get();
        $search = $request->get('search', '');

        if ($request->ajax() || $request->has('ajax')) {
            return view('university.partials._recent_applications_table', compact('recentApplications', 'search'))->render();
        }

        // Get unread notifications for the notifications center
        $notifications = ApplicationMessage::whereHas('application', function($q) use ($uniId) {
                $q->where('work_university_id', $uniId);
            })
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->with(['application.candidate', 'sender'])
            ->latest()
            ->get();

        $siteLocked = SiteSetting::get('site_locked', '0') === '1';
        $siteNotice = SiteSetting::get('site_notice', '');

        return view('university.dashboard', compact(
            'totalApps',
            'underStudyCount',
            'suspendedCount',
            'draftsCount',
            'draftApplications',
            'approvedCount',
            'recentApplications',
            'notifications',
            'universityName',
            'user',
            'siteLocked',
            'siteNotice'
        ));
    }

    public function drafts(Request $request)
    {
        $user = Auth::user();
        $uniId = $user->university_id;

        if (!$uniId) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'هذا المستخدم ليس مرتبطاً بأي جامعة.']);
        }

        $universityName = $user->university ? $user->university->name : 'الجامعة';

        $query = Application::where('work_university_id', $uniId)
            ->where('status', 'مسودة')
            ->with(['candidate', 'educations.level', 'educations.country', 'educations.university', 'educations.attachments']);

        $search = trim($request->get('search', ''));
        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhere('application_no', 'like', "%{$search}%")
                  ->orWhere('request_type', 'like', "%{$search}%")
                  ->orWhere('work_faculty', 'like', "%{$search}%")
                  ->orWhere('work_department', 'like', "%{$search}%")
                  ->orWhereHas('candidate', function($cq) use ($search) {
                      $cq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%");
                  });
            });
        }

        $drafts = $query->latest('updated_at')->paginate(20)->withQueryString();
        $draftsCount = Application::where('work_university_id', $uniId)->where('status', 'مسودة')->count();

        $notifications = ApplicationMessage::whereHas('application', function($q) use ($uniId) {
                $q->where('work_university_id', $uniId);
            })
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->with(['application.candidate', 'sender'])
            ->latest()
            ->get();

        $siteLocked = SiteSetting::get('site_locked', '0') === '1';
        $siteNotice = SiteSetting::get('site_notice', '');

        if ($request->ajax() || $request->has('ajax')) {
            return view('university.drafts.partials._table', compact(
                'drafts',
                'draftsCount',
                'search',
                'siteLocked'
            ))->render();
        }

        return view('university.drafts.index', compact(
            'drafts',
            'draftsCount',
            'search',
            'notifications',
            'universityName',
            'user',
            'siteLocked',
            'siteNotice'
        ));
    }

    public function messages()
    {
        $user = Auth::user();
        $uniId = $user->university_id;

        // Fetch all conversations/messages for this university's applications
        $messages = ApplicationMessage::whereHas('application', function($q) use ($uniId) {
                $q->where('work_university_id', $uniId);
            })
            ->with(['application.candidate', 'sender'])
            ->latest()
            ->paginate(15);

        // Mark all as read when visiting messages list
        ApplicationMessage::whereHas('application', function($q) use ($uniId) {
                $q->where('work_university_id', $uniId);
            })
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // Get unread notifications again (should be empty now)
        $notifications = collect();

        return view('university.messages.index', compact('messages', 'notifications'));
    }

    public function replyMessage(Request $request, $appId)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $app = Application::where('id', $appId)
            ->where('work_university_id', Auth::user()->university_id)
            ->firstOrFail();

        if ($app->isArchived()) {
            return redirect()->back()->with('error', 'المعاملة مؤرشفة رسمياً ومغلقة (للاطلاع فقط). لا يمكن إرسال ردود جديدة.');
        }

        ApplicationMessage::create([
            'application_id' => $app->id,
            'sender_id' => Auth::id(),
            'message' => $request->message,
            'is_read' => false,
        ]);

        return redirect()->back()->with('success', 'تم إرسال ردكم إلى مدير التعادل بنجاح.');
    }

    public function nudgeApplication($appId)
    {
        $user = Auth::user();
        $app = Application::where('id', $appId)
            ->where('work_university_id', $user->university_id)
            ->firstOrFail();

        if ($app->isArchived()) {
            return redirect()->back()->with('error', 'المعاملة مؤرشفة رسمياً ومغلقة (للاطلاع فقط).');
        }

        $uniName = $user->university ? $user->university->name : 'الجامعة';
        $candidateName = $app->candidate ? $app->candidate->full_name : 'المرشح';

        ApplicationMessage::create([
            'application_id' => $app->id,
            'sender_id' => $user->id,
            'message' => "[طلب حث واستعجال]: تطلب جامعة ({$uniName}) تسريع واستعجال دراسة معاملة المرشح ({$candidateName}) رقم الطلب (#" . ($app->application_no ?? $app->id) . ").",
            'is_read' => false,
        ]);

        return redirect()->back()->with('success', 'تم إرسال تذكير وحث المعاملة رقم (#' . ($app->application_no ?? $app->id) . ') إلى مدير التعادل بوزارة التعليم العالي بنجاح.');
    }

    /**
     * حذف طلب من بوابة الجامعة — مسموح في أي مرحلة قبل الأرشفة.
     * متى ما تأرشف الطلب في أرشيف الجامعة (تم الصدور أو صدر له قرار رسمي) لا يمكن حذفه من عندها.
     */
    public function deleteApplication(Request $request, $appId)
    {
        $user = Auth::user();
        $uniId = (int) $user->university_id;

        $app = Application::with(['candidate', 'decisions'])
            ->where('id', $appId)
            ->where('work_university_id', $uniId)
            ->excludeTransferredOut()
            ->firstOrFail();

        if (!$app->canBeDeletedByUniversity()) {
            return redirect()->back()->with(
                'error',
                'لا يمكن حذف هذا الطلب من بوابة الجامعة لأنه مؤرشف رسمياً في سجل الجامعة. يُسمح للجامعة بحذف الطلب نهائياً في أي مرحلة قبل الأرشفة فقط.'
            );
        }

        $summary = ApplicationDeletionService::deletePermanently($app);

        $msg = 'تم حذف الطلب رقم (' . $summary['application_no'] . ') للمرشح (' . $summary['candidate_name'] . ') نهائياً من النظام'
            . ($summary['candidate_purged']
                ? '، ويمكن للمرشح التقديم مجدداً كأنه أول مرة ومن أي جامعة.'
                : '.');

        if ($request->boolean('from_portal')) {
            return redirect()->route('university.apply.portal', ['recheck' => 1])->with('success', $msg);
        }

        $redirectTo = (string) $request->input('redirect_to', '');
        $referer = (string) $request->headers->get('referer', '');
        if ($redirectTo === 'dashboard' || ($referer !== '' && str_contains($referer, '/applications/' . $appId))) {
            return redirect()->route('university.dashboard')->with('success', $msg);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * إلغاء/حذف طلب من بوابة الفحص للجامعة — متاح في أي مرحلة قبل الأرشفة.
     */
    public function cancelApplication(Request $request, $appId)
    {
        $request->merge(['from_portal' => true]);
        return $this->deleteApplication($request, $appId);
    }

    public function showMozhakkara($appId)
    {
        $user = Auth::user();
        $query = Application::where('id', $appId);
        $isAdmin = $user && $user->isCouncilStaff();
        if (!$isAdmin && $user && $user->university_id) {
            $query->where('work_university_id', $user->university_id)->excludeTransferredOut();
        }
        $application = $query->with([
                'candidate.nationality',
                'workUniversity',
                'courses',
                'experiences',
                'parentApplication.workUniversity',
                'parentApplication.latestDecision',
                'educations.level',
                'educations.country',
                'educations.university',
                'educations.residences',
                'educations.attachments.attachmentType'
            ])->firstOrFail();

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        return view('university.applications.mozhakkara', compact(
            'application',
            'candidate',
            'highSchoolEd',
            'bachelorEd',
            'diplomaEd',
            'masterEd',
            'phdEd'
        ));
    }

    public function downloadPdf($appId)
    {
        $user = Auth::user();
        $query = Application::where('id', $appId);
        $isAdmin = $user && $user->isCouncilStaff();
        if (!$isAdmin && $user && $user->university_id) {
            $query->where('work_university_id', $user->university_id)->excludeTransferredOut();
        }
        $application = $query->with([
                'candidate.nationality',
                'workUniversity',
                'courses',
                'experiences',
                'parentApplication.workUniversity',
                'parentApplication.latestDecision',
                'educations.level',
                'educations.country',
                'educations.university',
                'educations.residences'
            ])->firstOrFail();

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        $pdfContent = \App\Http\Controllers\Admin\PdfReportController::buildSinglePageMozhakkaraPdf(compact(
            'application',
            'candidate',
            'highSchoolEd',
            'bachelorEd',
            'diplomaEd',
            'masterEd',
            'phdEd'
        ));

        $safeAppNo = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $application->application_no ?? ('App_' . $application->id));
        $candidateName = $candidate ? preg_replace('/[^\p{L}\p{N}\s\-_]/u', '', $candidate->full_name) : '';
        $cleanCandidateName = trim(preg_replace('/\s+/', '_', $candidateName));

        $fileName = 'Mozhakkara_' . $safeAppNo . ($cleanCandidateName ? '_' . $cleanCandidateName : '') . '.pdf';
        $disposition = request()->has('inline') ? 'inline' : 'attachment';

        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Length'      => strlen($pdfContent),
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma'              => 'public',
        ]);
    }

    public function downloadConsolidatedPdf($appId)
    {
        $user = Auth::user();
        $query = Application::where('id', $appId);

        $isAdmin = $user && $user->isCouncilStaff();
        if (!$isAdmin && $user && $user->university_id) {
            $query->where('work_university_id', $user->university_id)->excludeTransferredOut();
        }

        $application = $query->with([
            'candidate.nationality',
            'workUniversity',
            'courses',
            'experiences',
            'parentApplication.workUniversity',
            'parentApplication.latestDecision',
            'parentApplication.courses',
            'parentApplication.educations.attachments.attachmentType',
            'parentApplication.decisions',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType',
            'decisions',
            'latestDecision',
        ])->firstOrFail();

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        // 1. Generate single-page A4 Mozhakkara PDF using DomPDF
        $mozhakkaraBytes = \App\Http\Controllers\Admin\PdfReportController::buildSinglePageMozhakkaraPdf(compact(
            'application', 'candidate', 'highSchoolEd', 'bachelorEd', 'diplomaEd', 'masterEd', 'phdEd'
        ));
        $mozhakkaraTmpPath = storage_path('app/tmp_mozhakkara_uni_' . $appId . '_' . uniqid() . '.pdf');
        file_put_contents($mozhakkaraTmpPath, $mozhakkaraBytes);

        // 2. Build consolidated PDF via PdfMergerService (merges Mozhakkara + decisions + all attachments)
        $mergedContent = PdfMergerService::buildConsolidatedPdf($mozhakkaraTmpPath, $application);
        @unlink($mozhakkaraTmpPath);

        if (!$mergedContent) {
            $mergedContent = $mozhakkaraBytes;
        }

        // 3. Output merged PDF with clean, descriptive filename
        $safeAppNo = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $application->application_no ?? ('App_' . $application->id));
        $candidateName = $candidate ? preg_replace('/[^\p{L}\p{N}\s\-_]/u', '', $candidate->full_name) : '';
        $cleanCandidateName = trim(preg_replace('/\s+/', '_', $candidateName));

        $fileName = 'Merged_Package_' . $safeAppNo . ($cleanCandidateName ? '_' . $cleanCandidateName : '') . '.pdf';

        $disposition = request()->has('download') ? 'attachment' : 'inline';

        return response($mergedContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'public',
        ]);
    }

    public function editApplication($appId)
    {
        $user = Auth::user();
        $application = Application::where('id', $appId)
            ->where('work_university_id', $user->university_id)
            ->firstOrFail();

        if (str_contains($application->request_type, 'سماح') || str_contains($application->request_type, 'هيئة تدريسية')) {
            return redirect()->route('university.apply.faculty_permission', ['draft_id' => $application->id]);
        }

        $isDoctorate = str_contains($application->request_type, 'دكتوراه') || str_contains($application->request_type, 'دكتورة') || $application->educations()->whereHas('level', function($q) { $q->where('name', 'like', '%دكتور%'); })->exists();
        $isForeign = str_contains($application->request_type, 'خارجي') || str_contains($application->request_type, 'غير سوري');

        if ($isDoctorate && $isForeign) {
            return redirect()->route('university.apply.foreign_doctorate', ['draft_id' => $application->id]);
        }

        if ($isForeign) {
            return redirect()->route('university.apply.foreign_masters_applied', ['draft_id' => $application->id]);
        }

        if ($isDoctorate) {
            return redirect()->route('university.apply.syrian_doctorate', ['draft_id' => $application->id]);
        }

        $reqType = $application->request_type ?? '';
        if (str_contains($reqType, 'تطبيقي')) {
            return redirect()->route('university.apply.syrian_masters_applied', ['draft_id' => $application->id]);
        }
        if (str_contains($reqType, 'نظري')) {
            return redirect()->route('university.apply.syrian_masters_theoretical', ['draft_id' => $application->id]);
        }

        // Legacy fallback based on stored experience days
        if ($application->total_experience_days >= 730) {
            return redirect()->route('university.apply.syrian_masters_theoretical', ['draft_id' => $application->id]);
        }

        return redirect()->route('university.apply.syrian_masters_applied', ['draft_id' => $application->id]);
    }

    public function updateApplication(Request $request, $appId)
    {
        $user = Auth::user();
        $app = Application::where('id', $appId)
            ->where('work_university_id', $user->university_id)
            ->firstOrFail();

        // التحقق من صحة المدخلات والملفات المرفوعة قبل التحديث
        $validated = $request->validate([
            'candidate' => 'nullable|array',
            'candidate.full_name' => 'nullable|string|max:255',
            'candidate.father_name' => 'nullable|string|max:255',
            'candidate.mother_name' => 'nullable|string|max:255',
            'candidate.national_id' => 'nullable|string|max:50',
            'candidate.dob' => 'nullable|date',
            'candidate.email' => 'nullable|email|max:255',
            'candidate.mobile' => 'nullable|string|max:50',
            'candidate.job_title' => 'nullable|string|max:255',
            'candidate.address' => 'nullable|string|max:500',
            'educations' => 'nullable|array',
            'educations.*.country_id' => 'nullable|integer|exists:lookup_countries,id',
            'educations.*.university_id' => 'nullable|integer|exists:lookup_universities,id',
            'educations.*.section_name' => 'nullable|string|max:255',
            'educations.*.faculty' => 'nullable|string|max:255',
            'educations.*.department' => 'nullable|string|max:255',
            'educations.*.general_specialization' => 'nullable|string|max:255',
            'educations.*.exact_specialization' => 'nullable|string|max:255',
            'educations.*.supervisor_name' => 'nullable|string|max:255',
            'educations.*.rank' => 'nullable|string|max:100',
            'educations.*.registration_date' => 'nullable|date',
            'educations.*.defense_date' => 'nullable|date',
            'educations.*.grant_date' => 'nullable|date',
            'educations.*.notes' => 'nullable|string|max:1000',
            'educations.*.thesis_title' => 'nullable|string|max:2000',
            'attachments' => 'nullable|array',
            'attachments.*.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        // Update candidate details if provided
        if (!empty($validated['candidate'])) {
            $candidate = $app->candidate;
            if ($candidate) {
                $candidate->update(array_filter($validated['candidate'], fn($v) => $v !== null && $v !== ''));
            }
        }

        // Update educations if provided
        if (!empty($validated['educations'])) {
            foreach ($validated['educations'] as $edId => $edData) {
                $ed = \App\Models\Education::where('id', $edId)->where('application_id', $app->id)->first();
                if ($ed) {
                    $ed->update(array_filter($edData, fn($v) => $v !== null));
                }
            }
        }

        // Handle attachment files uploaded by university
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $edId => $files) {
                $ed = \App\Models\Education::where('id', $edId)->where('application_id', $app->id)->first();
                if ($ed) {
                    if (is_array($files)) {
                        foreach ($files as $fileKey => $file) {
                            if ($file && $file->isValid()) {
                                $path = $file->store('attachments/' . $app->id, 'public');
                                \App\Models\EducationAttachment::create([
                                    'education_id' => $ed->id,
                                    'attachment_type_id' => \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS,
                                    'file_path' => $path,
                                    'notes' => 'وثيقة مستكملة مرفوعة من صفحة الجامعة',
                                ]);
                            }
                        }
                    } elseif ($files && $files->isValid()) {
                        $path = $files->store('attachments/' . $app->id, 'public');
                        \App\Models\EducationAttachment::create([
                            'education_id' => $ed->id,
                            'attachment_type_id' => \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS,
                            'file_path' => $path,
                            'notes' => 'وثيقة مستكملة مرفوعة من صفحة الجامعة',
                        ]);
                    }
                }
            }
        }

        // Update status to تحت التدقيق الأولي
        $app->status = 'تحت التدقيق الأولي';
        $app->save();

        // Automated notification message to admin & university
        $candidateName = $app->candidate ? $app->candidate->full_name : '';
        $uniName = $user->university ? $user->university->name : 'الجامعة';
        $appNo = $app->application_no ?? ('App_' . $app->id);

        // 1. Notification to Admin
        ApplicationMessage::create([
            'application_id' => $app->id,
            'sender_id' => $user->id,
            'message' => "[استكمال وتعديل وثائق]: قامت جامعة ({$uniName}) بالانتهاء من تعديل واستكمال الوثائق والبيانات المطلوبة للطلب رقم (#{$appNo}) للمرشح ({$candidateName}). تم تحويل حالة المعاملة تلقائياً إلى (تحت التدقيق الأولي).",
            'is_read' => false,
        ]);

        // 2. Notification to University
        $systemAdminId = User::whereHas('role', function($q) {
            $q->where('name', 'admin');
        })->where('id', '!=', $user->id)->value('id') ?? 1;

        $app->notifyUniversityOfStatusChange('تحت التدقيق الأولي', 'تم استلام التعديلات والمرفقات المطلوبة بنجاح من الجامعة وتحويل المعاملة للتدقيق الأولي.', $systemAdminId);

        return redirect()->route('university.dashboard')
            ->with('success', 'تم تعديل البيانات وإضافة المرفقات والوثائق المطلوبة للطلب رقم (#' . $appNo . ') بنجاح! تم تحويل حالة المعاملة إلى (تحت التدقيق الأولي) وإشعار وزارة التعليم العالي.');
    }

    public function requiredDocuments()
    {
        $user = Auth::user();
        $uniId = $user->university_id;
        $notifications = ApplicationMessage::whereHas('application', function($q) use ($uniId) {
                $q->where('work_university_id', $uniId);
            })
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->with(['application.candidate', 'sender'])
            ->latest()
            ->get();

        return view('university.required_documents', compact('notifications'));
    }

    public function deleteDraft($appId)
    {
        $user = Auth::user();
        $app = Application::with('candidate')
            ->where('id', $appId)
            ->where('work_university_id', $user->university_id)
            ->where('status', 'مسودة')
            ->firstOrFail();

        ApplicationDeletionService::deletePermanently($app);

        return redirect()->back()->with('success', 'تم حذف مسودة الطلب وملفاتها بنجاح.');
    }

    public function showApplication($appId)
    {
        $user = Auth::user();
        $query = Application::where('id', $appId);

        $isAdmin = $user && $user->isCouncilStaff();
        if (!$isAdmin && $user && $user->university_id) {
            $query->where('work_university_id', $user->university_id)->excludeTransferredOut();
        }

        $application = $query->with([
            'candidate.nationality',
            'workUniversity',
            'courses',
            'experiences',
            'messages.sender',
            'latestDecision',
            'decisions',
            'parentApplication.educations.attachments.attachmentType',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType'
        ])->firstOrFail();

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        $notifications = ApplicationMessage::whereHas('application', function($q) use ($user) {
                $q->where('work_university_id', $user->university_id);
            })
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->get();

        return view('university.applications.show', compact(
            'application',
            'candidate',
            'highSchoolEd',
            'bachelorEd',
            'diplomaEd',
            'masterEd',
            'phdEd',
            'notifications'
        ));
    }

    /**
     * View the issued official decisions for an application inline in the browser.
     * Merges both Equivalence and Eligibility decisions into a single PDF if both exist,
     * or opens the single PDF decision directly.
     */
    public function viewDecisionPdf($appId)
    {
        $user = Auth::user();
        $query = Application::with(['candidate', 'decisions', 'latestDecision']);

        $isAdmin = $user && $user->isCouncilStaff();
        if (!$isAdmin && $user && $user->university_id) {
            $query->where('work_university_id', $user->university_id)->excludeTransferredOut();
        }

        $app = $query->findOrFail($appId);

        $decision = $app->latestDecision ?? $app->decisions()->latest()->first();
        if (!$decision) {
            abort(404, 'لم يتم العثور على قرارات رسمية صادرة لهذه المعاملة.');
        }

        $hasEquiv = !empty($decision->file_path) && Storage::disk('public')->exists($decision->file_path);
        $hasElig  = !empty($decision->eligibility_file_path) && Storage::disk('public')->exists($decision->eligibility_file_path);

        if (!$hasEquiv && !$hasElig) {
            abort(404, 'ملفات القرارات الصادرة غير متوفرة في التخزين.');
        }

        $candName = $app->candidate?->full_name ?? 'المرشح';
        $cleanName = trim(preg_replace('/[^\p{L}\p{N}\s\-_]/u', '', $candName));
        $cleanName = str_replace(' ', '_', $cleanName) ?: 'المرشح';

        // 1. Both Equivalence and Eligibility Decisions exist -> Merge into a single PDF
        if ($hasEquiv && $hasElig) {
            $merger = new Fpdi();

            $equivFullPath = Storage::disk('public')->path($decision->file_path);
            $eligFullPath  = Storage::disk('public')->path($decision->eligibility_file_path);

            // Add Equivalence decision pages
            try {
                $extEquiv = strtolower(pathinfo($equivFullPath, PATHINFO_EXTENSION));
                if ($extEquiv === 'pdf') {
                    $pageCount = $merger->setSourceFile($equivFullPath);
                    for ($p = 1; $p <= $pageCount; $p++) {
                        $tplId = $merger->importPage($p);
                        $size = $merger->getTemplateSize($tplId);
                        $merger->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $merger->useTemplate($tplId);
                    }
                } else {
                    $merger->AddPage('P', 'A4');
                    $merger->Image($equivFullPath, 10, 10, 190);
                }
            } catch (\Throwable $e) {}

            // Add Eligibility decision pages
            try {
                $extElig = strtolower(pathinfo($eligFullPath, PATHINFO_EXTENSION));
                if ($extElig === 'pdf') {
                    $pageCount = $merger->setSourceFile($eligFullPath);
                    for ($p = 1; $p <= $pageCount; $p++) {
                        $tplId = $merger->importPage($p);
                        $size = $merger->getTemplateSize($tplId);
                        $merger->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $merger->useTemplate($tplId);
                    }
                } else {
                    $merger->AddPage('P', 'A4');
                    $merger->Image($eligFullPath, 10, 10, 190);
                }
            } catch (\Throwable $e) {}

            $mergedPdfContent = $merger->Output('S');
            $fileName = 'حزمة_القرارات_الرسمية_' . $cleanName . '.pdf';

            return response($mergedPdfContent, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
                'Cache-Control'       => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
                'Pragma'              => 'public',
            ]);
        }

        // 2. Only ONE Decision exists (e.g. Applied Master or Faculty Permission) -> Serve single PDF directly
        $singleRelPath = $hasEquiv ? $decision->file_path : $decision->eligibility_file_path;
        $singleFullPath = Storage::disk('public')->path($singleRelPath);
        $ext = strtolower(pathinfo($singleFullPath, PATHINFO_EXTENSION));

        $fileName = ($hasEquiv ? 'قرار_التعادل_' : 'قرار_الأهلية_') . $cleanName . '.' . $ext;
        $mime = Storage::disk('public')->mimeType($singleRelPath) ?: 'application/pdf';

        return response()->file($singleFullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma'              => 'public',
        ]);
    }

    /**
     * University Archive: View all finalized and issued decisions & academic dossiers for this university.
     */
    public function archive(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user && $user->role && $user->role->name === 'admin';
        $uniId = $user->university_id;

        if (!$isAdmin && !$uniId) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'هذا المستخدم ليس مرتبطاً بأي جامعة.']);
        }

        $universityName = $user->university ? $user->university->name : ($isAdmin ? 'الجامعات (إشراف إدارة)' : 'الجامعة');
        $search = trim((string) $request->get('search', ''));
        $trackFilter = (string) $request->get('track', 'all');
        $yearFilter = (string) $request->get('year', '');
        $universityFilter = $request->integer('university_id');

        $query = $this->buildUniversityArchiveQuery($request, $user, $isAdmin);
        $archivedApplications = $query->latest('updated_at')->paginate(15)->withQueryString();

        $baseCountQuery = Application::where('status', '!=', 'ملغى')
            ->excludeTransferredOut()
            ->where(function ($q) {
                $q->whereIn('status', ['تم الصدور', 8, '8', 'موافقة'])
                  ->orWhereHas('decisions');
            });

        if (!$isAdmin) {
            $baseCountQuery->where('work_university_id', $uniId);
        }

        // استعلام تجميعي واحد بدل 6 استعلامات COUNT منفصلة مع استعلامات فرعية متكررة
        $groupedArchiveCounts = (clone $baseCountQuery)
            ->select('request_type', 'status', DB::raw('COUNT(*) as aggregate_count'))
            ->groupBy('request_type', 'status')
            ->get();

        $kpi = [
            'total'       => 0,
            'phd'         => 0,
            'master_theo' => 0,
            'master_app'  => 0,
            'faculty'     => 0,
            'rejected'    => 0,
        ];

        foreach ($groupedArchiveCounts as $row) {
            $cnt = (int) $row->aggregate_count;
            $kpi['total'] += $cnt;

            $rawReq = $row->getRawOriginal('request_type');
            $reqName = is_numeric($rawReq)
                ? (ApplicationRequestType::nameById((int) $rawReq) ?? '')
                : (string) $rawReq;

            $rawStatus = $row->getRawOriginal('status');
            $statusName = is_numeric($rawStatus)
                ? (ApplicationStatus::nameById((int) $rawStatus) ?? (string) $rawStatus)
                : (string) $rawStatus;

            if (str_contains($reqName, 'دكتور') || str_contains($reqName, 'دكتورة')) {
                $kpi['phd'] += $cnt;
            }
            if (str_contains($reqName, 'ماجستير') && str_contains($reqName, 'نظري')) {
                $kpi['master_theo'] += $cnt;
            }
            if (str_contains($reqName, 'ماجستير') && str_contains($reqName, 'تطبيقي')) {
                $kpi['master_app'] += $cnt;
            }
            if (str_contains($reqName, 'سماح') || str_contains($reqName, 'تدريس')) {
                $kpi['faculty'] += $cnt;
            }
            if (in_array($statusName, ['مرفوض'], true) || in_array((int) $rawStatus, [9, 10], true)) {
                $kpi['rejected'] += $cnt;
            }
        }

        $decisionYears = (clone $baseCountQuery)
            ->with('latestDecision')
            ->get(['id', 'updated_at'])
            ->toBase()
            ->map(function ($a) {
                $dt = $a->latestDecision?->decision_date ?? $a->updated_at;
                return $dt ? (int) \Carbon\Carbon::parse($dt)->format('Y') : (int) date('Y');
            });

        $years = $decisionYears
            ->merge(range((int) date('Y'), 2020))
            ->unique()
            ->sortDesc()
            ->values();

        $universitiesGrouped = LookupUniversity::archiveFilterGrouped();

        $notificationsQuery = ApplicationMessage::where('sender_id', '!=', $user->id)->where('is_read', false);
        if (!$isAdmin) {
            $notificationsQuery->whereHas('application', fn($q) => $q->where('work_university_id', $uniId));
        }
        $notifications = $notificationsQuery->with(['application.candidate', 'sender'])->latest()->get();

        $draftsCount = $isAdmin ? Application::where('status', 'مسودة')->count() : Application::where('work_university_id', $uniId)->where('status', 'مسودة')->count();
        $approvedCount = $kpi['total'];

        return view('university.archive.index', compact(
            'archivedApplications',
            'kpi',
            'search',
            'trackFilter',
            'yearFilter',
            'universityFilter',
            'universitiesGrouped',
            'years',
            'universityName',
            'notifications',
            'draftsCount',
            'approvedCount',
            'user'
        ));
    }

    /**
     * بناء استعلام الأرشيف المشترك بين شاشة العرض والتصدير إلى Excel
     */
    private function buildUniversityArchiveQuery(Request $request, $user, bool $isAdmin)
    {
        $uniId = $user->university_id;

        $query = Application::query()
            ->select([
                'id',
                'candidate_id',
                'parent_application_id',
                'service_type_id',
                'application_no',
                'request_type',
                'application_purpose',
                'previous_service_code',
                'work_university_id',
                'work_faculty',
                'work_department',
                'status',
                'created_at',
                'updated_at',
            ])
            ->where('status', '!=', 'ملغى')
            ->excludeTransferredOut()
            ->where(function ($q) {
                $q->whereIn('status', ['تم الصدور', 8, '8', 'موافقة'])
                  ->orWhereHas('decisions');
            })
            ->with([
                'candidate:id,full_name,national_id',
                'workUniversity:id,name',
                'parentApplication:id,work_university_id',
                'parentApplication.workUniversity:id,name',
                'decisions:id,application_id,decision_no,decision_date,file_path,eligibility_decision_no,eligibility_decision_date,document_type,created_at',
                'latestDecision' => function ($q) {
                    $q->select([
                        'application_decisions.id',
                        'application_decisions.application_id',
                        'application_decisions.decision_no',
                        'application_decisions.decision_date',
                        'application_decisions.file_path',
                        'application_decisions.eligibility_decision_no',
                        'application_decisions.eligibility_decision_date',
                        'application_decisions.document_type',
                        'application_decisions.created_at',
                    ]);
                },
            ]);

        if (!$isAdmin) {
            $query->where('work_university_id', $uniId);
        }

        $search = trim((string) $request->get('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('application_no', 'like', "%{$search}%")
                  ->orWhere('work_faculty', 'like', "%{$search}%")
                  ->orWhere('work_department', 'like', "%{$search}%")
                  ->orWhereHas('candidate', function ($cq) use ($search) {
                      $cq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%");
                  })
                  ->orWhereHas('decisions', function ($dq) use ($search) {
                      $dq->where('decision_no', 'like', "%{$search}%");
                  });
            });
        }

        $trackFilter = (string) $request->get('track', 'all');
        if ($trackFilter !== '' && $trackFilter !== 'all') {
            if ($trackFilter === 'phd') {
                $query->where(function ($q) {
                    $q->where('request_type', 'like', '%دكتور%')->orWhere('request_type', 'like', '%دكتورة%');
                });
            } elseif ($trackFilter === 'master-theo') {
                $query->where('request_type', 'like', '%ماجستير%')->where('request_type', 'like', '%نظري%');
            } elseif ($trackFilter === 'master-app') {
                $query->where('request_type', 'like', '%ماجستير%')->where('request_type', 'like', '%تطبيقي%');
            } elseif ($trackFilter === 'faculty') {
                $query->where(function ($q) {
                    $q->where('request_type', 'like', '%سماح%')->orWhere('request_type', 'like', '%تدريس%');
                });
            } elseif ($trackFilter === 'rejected') {
                $query->whereIn('status', ['مرفوض', 9, '9', 10, '10']);
            }
        }

        $yearFilter = trim((string) $request->get('year', ''));
        if ($yearFilter !== '' && $yearFilter !== 'all') {
            $yearInt = (int) $yearFilter;
            $query->where(function ($yq) use ($yearInt) {
                $yq->whereHas('decisions', fn ($dq) => $dq->whereYear('decision_date', $yearInt))
                   ->orWhere(function ($fb) use ($yearInt) {
                       $fb->whereDoesntHave('decisions', fn ($dq) => $dq->whereNotNull('decision_date'))
                          ->whereYear('updated_at', $yearInt);
                   });
            });
        }

        $universityFilter = $request->integer('university_id');
        if ($universityFilter > 0) {
            $query->where(function ($uq) use ($universityFilter) {
                $uq->where('work_university_id', $universityFilter)
                   ->orWhereHas('educations', fn ($eq) => $eq->where('university_id', $universityFilter));
            });
        }

        return $query;
    }

    /**
     * تصدير أرشيف الجامعات إلى ملف Excel متوافق مع اللغة العربية حسب الفلاتر والسنوات المحددة
     */
    public function exportArchiveExcel(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user && $user->role && $user->role->name === 'admin';
        if (!$isAdmin && !$user?->university_id) {
            abort(403, 'غير مصرح بالوصول إلى الأرشيف.');
        }

        $applications = $this->buildUniversityArchiveQuery($request, $user, $isAdmin)
            ->with([
                'educations:id,application_id,university_id,university_other',
                'educations.university:id,name',
            ])
            ->latest('updated_at')
            ->get();

        $yearFilter = trim((string) $request->get('year', ''));
        $yearLabel = ($yearFilter !== '' && $yearFilter !== 'all') ? ('_' . (int) $yearFilter) : '_جميع_السنوات';
        $filename = 'أرشيف_الجامعة' . $yearLabel . '_' . date('Y-m-d') . '.xls';
        $themeAccent = SiteSetting::themeMode() === SiteSetting::SITE_THEME_GREEN ? '#094239' : '#18263d';
        $themeGold = SiteSetting::themeMode() === SiteSetting::SITE_THEME_GREEN ? '#b9a779' : '#b8964c';
        $universityName = $user->university ? $user->university->name : ($isAdmin ? 'كافة الجامعات' : 'الجامعة');

        $safeCell = static function ($value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $str = "'" . $str;
            }
            return e($str);
        };

        $headers = [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($applications, $yearFilter, $themeAccent, $themeGold, $universityName, $safeCell) {
            $sheetTitle = ($yearFilter !== '' && $yearFilter !== 'all')
                ? ('كشف قرارات عام ' . (int) $yearFilter)
                : 'سجل الأرشيف الشامل لجميع السنوات';

            echo "\xEF\xBB\xBF";
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
            echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>';
            echo '<x:Name>أرشيف القرارات</x:Name>';
            echo '<x:WorksheetOptions><x:DisplayRightToLeft/></x:WorksheetOptions>';
            echo '</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
            echo '<style>';
            echo 'body { font-family: "Segoe UI", Tahoma, Arial, sans-serif; direction: rtl; text-align: right; }';
            echo 'table { border-collapse: collapse; direction: rtl; width: 100%; }';
            echo 'th { background-color: ' . $themeAccent . '; color: #ffffff; font-weight: bold; border: 1px solid ' . $themeGold . '; padding: 10px 12px; font-size: 13px; text-align: right; }';
            echo 'td { border: 1px solid #cbd5e1; padding: 8px 10px; font-size: 12px; vertical-align: middle; text-align: right; }';
            echo 'tr:nth-child(even) td { background-color: #f8fafc; }';
            echo '</style></head><body dir="rtl">';
            echo '<h3 style="color:' . $themeAccent . '; margin-bottom: 4px;">الجمهورية العربية السورية - مجلس التعليم العالي</h3>';
            echo '<h4 style="color:' . $themeGold . '; margin-top: 0; margin-bottom: 6px;">أرشيف القرارات الأكاديمية — ' . e($universityName) . ' (' . e($sheetTitle) . ')</h4>';
            echo '<p style="color:#475569; font-size:12px; margin-bottom: 12px;">تاريخ التصدير: ' . date('Y-m-d') . ' | عدد السجلات: ' . $applications->count() . '</p>';
            echo '<table border="1"><thead><tr>';
            echo '<th style="text-align:center;">رقم المعاملة</th>';
            echo '<th>اسم المرشح</th>';
            echo '<th style="text-align:center;">الرقم الوطني</th>';
            echo '<th>المسار الأكاديمي</th>';
            echo '<th>الجامعة الطالبة</th>';
            echo '<th>الكلية والقسم</th>';
            echo '<th>جامعة التخرج</th>';
            echo '<th style="text-align:center;">رقم القرار</th>';
            echo '<th style="text-align:center;">تاريخ القرار</th>';
            echo '<th style="text-align:center;">رقم قرار الأهلية</th>';
            echo '<th style="text-align:center;">تاريخ قرار الأهلية</th>';
            echo '<th style="text-align:center;">العام</th>';
            echo '<th>الحالة النهائية</th>';
            echo '</tr></thead><tbody>';

            foreach ($applications as $app) {
                $cand = $app->candidate;
                $dec = $app->latestDecision ?? $app->decisions->first();
                $isRejected = in_array($app->status, ['مرفوض', 9, '9', 10, '10'], true) || in_array($app->status, ['9', '10']);
                $rawDate = $dec?->decision_date ?? $app->updated_at ?? $app->created_at;
                $dateStr = $rawDate ? \Carbon\Carbon::parse($rawDate)->format('Y-m-d') : '—';
                $yearStr = $rawDate ? \Carbon\Carbon::parse($rawDate)->format('Y') : '—';
                $gradUni = $app->educations
                    ->sortByDesc('id')
                    ->map(fn ($e) => $e->university?->name ?? $e->university_other)
                    ->filter()
                    ->first() ?: '—';
                $facultyDept = trim(($app->work_faculty ?? '') . ($app->work_department ? ' - ' . $app->work_department : '')) ?: '—';

                echo '<tr>';
                echo '<td style="mso-number-format:\'\\@\'; text-align:center;">' . $safeCell($app->application_no ?? ('APP-' . $app->id)) . '</td>';
                echo '<td style="font-weight:bold;">' . $safeCell($cand?->full_name ?? 'غير محدد') . '</td>';
                echo '<td style="mso-number-format:\'\\@\'; text-align:center;">' . $safeCell($cand?->national_id ?? $cand?->id_number ?? '—') . '</td>';
                echo '<td>' . $safeCell($app->request_type ?? 'غير محدد') . '</td>';
                echo '<td>' . $safeCell($app->workUniversity?->name ?? '—') . '</td>';
                echo '<td>' . $safeCell($facultyDept) . '</td>';
                echo '<td>' . $safeCell($gradUni) . '</td>';
                echo '<td style="mso-number-format:\'\\@\'; text-align:center;">' . $safeCell($dec?->decision_no ?? '—') . '</td>';
                echo '<td style="text-align:center;">' . $safeCell($dateStr) . '</td>';
                echo '<td style="mso-number-format:\'\\@\'; text-align:center;">' . $safeCell($dec?->eligibility_decision_no ?? '—') . '</td>';
                echo '<td style="text-align:center;">' . $safeCell($dec?->eligibility_decision_date ? \Carbon\Carbon::parse($dec->eligibility_decision_date)->format('Y-m-d') : '—') . '</td>';
                echo '<td style="text-align:center;">' . $safeCell($yearStr) . '</td>';
                echo '<td>' . ($isRejected ? 'عدم موافقة (مرفوض)' : 'معتمد (تم الصدور)') . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table></body></html>';
        }, 200, $headers);
    }
}

