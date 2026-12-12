<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Application;
use App\Models\LookupUniversity;
use App\Models\ApplicationMessage;
use App\Models\ApplicationDecision;
use App\Models\ApplicationStatus;
use App\Models\ApplicationRequestType;
use App\Services\ApplicationDeletionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApplicationsController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        $universityFilter = $request->query('university_id');
        $requestTypeFilter = $request->query('request_type');
        $purposeFilter = trim((string) $request->query('purpose', ''));
        $searchQuery = $request->query('search');

        $cancelledStatusId = ApplicationStatus::idByName('ملغى');
        $excludedStatuses = array_values(array_filter(
            ['مسودة', 1, '1', 'تم الصدور', 8, '8', 'ملغى', $cancelledStatusId, $cancelledStatusId ? (string) $cancelledStatusId : null],
            fn ($v) => $v !== null && $v !== ''
        ));

        // Exclude drafts (مسودة), cancelled (ملغى), finalized/archived transactions, and closed rejected transfer requests
        $baseQuery = Application::whereNotIn('status', $excludedStatuses)
            ->where(function ($q) {
                $q->whereNotIn('status', ['مرفوض', 9, '9', 10, '10'])
                  ->orWhere(function ($q2) {
                      $q2->whereDoesntHave('decisions')
                         ->where(function ($q3) {
                             $q3->whereNull('application_purpose')
                                ->orWhere('application_purpose', '!=', 'transfer');
                         });
                  });
            });

        // استعلام تجميعي واحد بدل 4 استعلامات COUNT منفصلة لتبويبات الغرض
        $purposeRow = (clone $baseQuery)
            ->selectRaw("COUNT(*) as total_all")
            ->selectRaw("SUM(CASE WHEN application_purpose IS NULL OR application_purpose = 'new' THEN 1 ELSE 0 END) as total_new")
            ->selectRaw("SUM(CASE WHEN application_purpose = 'upgrade' THEN 1 ELSE 0 END) as total_upgrade")
            ->selectRaw("SUM(CASE WHEN application_purpose = 'transfer' THEN 1 ELSE 0 END) as total_transfer")
            ->first();

        $purposeCounts = [
            'all'      => (int) ($purposeRow->total_all ?? 0),
            'new'      => (int) ($purposeRow->total_new ?? 0),
            'upgrade'  => (int) ($purposeRow->total_upgrade ?? 0),
            'transfer' => (int) ($purposeRow->total_transfer ?? 0),
        ];

        $query = (clone $baseQuery)
            ->select([
                'id',
                'candidate_id',
                'parent_application_id',
                'previous_service_code',
                'service_type_id',
                'application_no',
                'request_type',
                'application_purpose',
                'work_university_id',
                'work_faculty',
                'work_department',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with([
                'candidate:id,full_name,national_id',
                'candidate.applications:id,candidate_id,status',
                'workUniversity:id,name',
                'educations:id,application_id,education_level_id',
                'educations.level:id,name',
                'messages:id,application_id,sender_id,message,is_read,created_at',
                'messages.sender:id,name,role_id',
                'decisions:id,application_id,decision_no,decision_date,file_path,document_type',
                'serviceType:id,code,name_ar',
                'parentApplication:id,work_university_id,request_type,service_type_id,application_no',
                'parentApplication.workUniversity:id,name',
            ]);

        if ($purposeFilter === 'new') {
            $query->where(function ($q) {
                $q->whereNull('application_purpose')->orWhere('application_purpose', 'new');
            });
        } elseif ($purposeFilter === 'upgrade') {
            $query->where('application_purpose', 'upgrade');
        } elseif ($purposeFilter === 'transfer') {
            $query->where('application_purpose', 'transfer');
        }

        if ($statusFilter) {
            $query->where(function($q) use ($statusFilter) {
                $q->where('status', $statusFilter)
                  ->orWhere('status_id', $statusFilter);
            });
        }

        if ($requestTypeFilter) {
            $query->where(function($q) use ($requestTypeFilter) {
                $q->where('request_type', $requestTypeFilter)
                  ->orWhere('request_type_id', $requestTypeFilter);
            });
        }

        if ($universityFilter) {
            $query->where('work_university_id', $universityFilter);
        }

        if ($searchQuery) {
            $query->where(function($q) use ($searchQuery) {
                $q->where('application_no', 'like', '%'.$searchQuery.'%')
                  ->orWhere('work_faculty', 'like', '%'.$searchQuery.'%')
                  ->orWhere('work_department', 'like', '%'.$searchQuery.'%')
                  ->orWhereHas('candidate', function($cq) use ($searchQuery) {
                      $cq->where('full_name', 'like', '%'.$searchQuery.'%')
                        ->orWhere('national_id', 'like', '%'.$searchQuery.'%');
                  });
            });
        }

        if ($request->filled('national_id')) {
            $natId = trim($request->query('national_id'));
            $query->whereHas('candidate', function($cq) use ($natId) {
                $cq->where('national_id', 'like', '%'.$natId.'%');
            });
        }

        // Handle marking notification messages as read when clicked from header notification bell
        if ($request->has('open_message')) {
            $openAppId = $request->query('open_message');
            ApplicationMessage::where('application_id', $openAppId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $applications = $query->latest()->paginate(15);
        $universities = LookupUniversity::syrianAll();
        $requestTypesList = ApplicationRequestType::cachedAll()
            ->reject(fn ($t) => $t->name === 'مسودة')
            ->values();

        // الحالات التشغيلية للطلبات قيد الإنجاز فقط (تم إلغاء "تم الصدور" لأن المعاملات المكتملة تنتقل للأرشيف المركزي)
        $activeOperationalStatuses = [
            'تحت التدقيق الأولي',
            'بانتظار الوثائق',
            'لجنة عامة',
            'بانتظار لجنة إنتاج علمي',
            'بانتظار المقابلة',
            'بانتظار إصدار القرار',
            'مرفوض',
        ];
        $filterStatusesList = $activeOperationalStatuses;
        $statusesList = $activeOperationalStatuses;

        if ($request->ajax() || $request->has('ajax')) {
            return view('admin.applications.partials._table', compact(
                'applications',
                'universities',
                'statusesList',
                'filterStatusesList',
                'requestTypesList',
                'statusFilter',
                'universityFilter',
                'requestTypeFilter',
                'purposeFilter',
                'purposeCounts',
                'searchQuery'
            ))->render();
        }

        return view('admin.applications.index', compact(
            'applications',
            'universities',
            'statusesList',
            'filterStatusesList',
            'requestTypesList',
            'statusFilter',
            'universityFilter',
            'requestTypeFilter',
            'purposeFilter',
            'purposeCounts',
            'searchQuery'
        ));
    }

    // Action 1: Update Application Status (Active In-Progress Applications Only)
    public function updateStatus(Request $request, $id)
    {
        $app = Application::with([
            'candidate',
            'workUniversity',
            'decisions',
            'parentApplication.workUniversity',
            'parentApplication.latestDecision',
            'parentApplication.decisions',
        ])->findOrFail($id);

        // مسار مبسّط لمعاملات نقل المرشح: (تحت التدقيق الأولي / بانتظار الوثائق / موافقة فورية وأرشفة / عدم موافقة) دون صفحة إصدار القرارات
        if ($app->isTransfer()) {
            $request->validate([
                'status' => 'required|string|in:تحت التدقيق الأولي,بانتظار الوثائق,موافقة,تم الصدور,مرفوض',
            ], [
                'status.in' => 'معاملة نقل المرشح تقبل فقط: تحت التدقيق الأولي، بانتظار الوثائق، موافقة على النقل، أو عدم موافقة.',
            ]);

            $targetStatus = (string) $request->input('status');
            $candName = $app->candidate?->full_name ?? 'المرشح';
            $newUniName = $app->workUniversity?->name ?? 'الجامعة الجديدة';
            $prevUniName = $app->parentApplication?->workUniversity?->name;

            if (in_array($targetStatus, ['موافقة', 'تم الصدور'], true)) {
                DB::transaction(function () use ($app, $prevUniName) {
                    $app->status = 'تم الصدور';
                    $app->is_locked = true;
                    $app->rejection_reason = null;
                    $app->save();

                    // نسخ بيانات وملف القرار الرسمي الأصلي إلى سجل الأرشيف في الجامعة الجديدة حتى يظهر القرار معتمداً في أرشيفها
                    if ($app->decisions->isEmpty() && $app->parentApplication) {
                        $parentDec = $app->parentApplication->latestDecision ?? $app->parentApplication->decisions->first();
                        if ($parentDec) {
                            ApplicationDecision::create([
                                'application_id'            => $app->id,
                                'decision_no'               => $parentDec->decision_no,
                                'decision_date'             => $parentDec->decision_date,
                                'file_path'                 => $parentDec->file_path,
                                'eligibility_decision_no'   => $parentDec->eligibility_decision_no,
                                'eligibility_decision_date' => $parentDec->eligibility_decision_date,
                                'eligibility_file_path'     => $parentDec->eligibility_file_path,
                                'document_type'             => $parentDec->document_type ?: 'equivalence',
                                'issued_by'                 => Auth::id(),
                                'notes'                     => 'نقل مرشح معتمد' . ($prevUniName ? (' من: ' . $prevUniName) : ''),
                            ]);
                        }
                    }
                });

                $app->notifyUniversityOfStatusChange(
                    'تم الصدور',
                    'تمت الموافقة على معاملة نقل المرشح (' . $candName . ') إلى (' . $newUniName . ') وأرشفته رسمياً في سجل جامعتكم بنفس حالته الأكاديمية المعتمدة.'
                );

                return redirect()->back()->with(
                    'success',
                    'تمت الموافقة على نقل المرشح (' . $candName . ') إلى (' . $newUniName . ') وتحويله وأرشفته تلقائياً في أرشيف الجامعة والأرشيف المركزي.'
                );
            }

            if ($targetStatus === 'مرفوض') {
                $app->status = 'مرفوض';
                $app->is_locked = true;
                $app->rejection_reason = trim((string) $request->input('notes', '')) ?: 'عدم الموافقة على طلب نقل المرشح';
                $app->save();

                $app->notifyUniversityOfStatusChange(
                    'مرفوض',
                    'لم تتم الموافقة على طلب نقل المرشح (' . $candName . ')؛ يبقى المرشح مسجلاً في أرشيف جامعته السابقة على حالته الأصلية.'
                );

                return redirect()->back()->with(
                    'success',
                    'تم تسجيل عدم الموافقة على معاملة نقل المرشح (' . $candName . ') وإغلاقها (يبقى المرشح في أرشيف جامعته السابقة دون أي تأثير على سجله الأصلي).'
                );
            }

            // تحت التدقيق الأولي أو بانتظار الوثائق
            $app->status = $targetStatus;
            $app->rejection_reason = null;
            $app->save();
            $app->notifyUniversityOfStatusChange($app->status, $request->notes);

            return redirect()->back()->with('success', 'تم تحديث حالة معاملة النقل إلى (' . $app->status . ') وإشعار الجامعة.');
        }

        $request->validate([
            'status' => 'required|string|exists:application_statuses,name',
        ]);

        // إلغاء حالة "تم الصدور" من واجهة الطلبات قيد الإنجاز — المعاملة المكتملة تُصدر وتُؤرشف عبر صفحة إصدار القرارات إلى الأرشيف المركزي
        if ($request->status === 'تم الصدور') {
            return redirect()->back()->with('error', 'تم إلغاء التحويل المباشر لحالة (تم الصدور) من واجهة الطلبات قيد الإنجاز؛ عند اكتمال الطلب يُرفع القرار المختوم من صفحة إصدار القرارات لتُؤرشف المعاملة تلقائياً في الأرشيف المركزي.');
        }

        // معاملة السماح بالتدريس: تأخذ أربع حالات فقط (تحت التدقيق الأولي - بانتظار الوثائق - بانتظار إصدار القرار - مرفوض)
        $reqType = (string) ($app->request_type ?? '');
        $isFacultyPermission = str_contains($reqType, 'سماح') || str_contains($reqType, 'هيئة تدريسية');
        if ($isFacultyPermission && !in_array($request->status, ['تحت التدقيق الأولي', 'بانتظار الوثائق', 'بانتظار إصدار القرار', 'مرفوض'], true)) {
            return redirect()->back()->with('error', 'معاملة السماح بالتدريس تقبل أربع حالات فقط: (تحت التدقيق الأولي، بانتظار الوثائق، بانتظار إصدار القرار، عدم الموافقة/مرفوض).');
        }

        if ($request->status === 'بانتظار المقابلة' && !$app->requiresEligibility()) {
            return redirect()->back()->with('error', 'هذا النوع من المعاملات (' . $app->request_type . ') لا يتطلب مقابلة أو قرار أهلية.');
        }

        if ($request->status === 'بانتظار لجنة إنتاج علمي' && !$app->requiresScientificProduction()) {
            return redirect()->back()->with('error', 'لجنة الإنتاج العلمي مخصصة حصراً لمعاملات الدكتوراه (الداخلية والخارجية) ولا تشمل معاملات الماجستير أو السماح بالتدريس.');
        }

        $app->status = $request->status;
        if ($request->status === 'بانتظار لجنة إنتاج علمي') {
            $app->committee_track = 'scientific_production';
            if (empty($app->scientific_production_substatus)) {
                $app->scientific_production_substatus = 'awaiting_committee';
            }
        }
        if ($request->status !== 'مرفوض') {
            $app->rejection_reason = null;
            if ($app->committee_track === 'rejected') {
                $app->committee_track = null;
            }
        }
        $app->save();

        // Send automated notification message to university for any status update
        $app->notifyUniversityOfStatusChange($app->status, $request->notes);

        if ($app->status === 'مرفوض') {
            return redirect()->back()
                ->with('action_banner', [
                    'variant'        => 'danger',
                    'title'          => 'تم وضع حالة الطلب (#'.($app->application_no ?? $app->id).') على عدم موافقة (مرفوض)',
                    'message'        => 'يبقى الطلب ظاهراً في هذه الشاشة لإمكانية توليد كتاب عدم الموافقة / تحميله Word أو تعديل الحالة عند الحاجة، ولا ينتقل للأرشيف العام إلا بعد رفع الكتاب الموقّع والمختوم في صفحة إصدار القرارات.',
                    'generate_url'   => route('admin.reports.generate_decision', $app->id),
                    'generate_label' => 'توليد / Word كتاب عدم الموافقة',
                    'issue_url'      => route('admin.rejected_decisions.index', ['app_id' => $app->id]),
                    'issue_label'    => 'إصدار القرارات (رفع المختوم وأرشفته)',
                ]);
        }

        return redirect()->back()->with('success', 'تم تحديث حالة الطلب إلى (' . $app->status . ') بنجاح وإشعار الجامعة.');
    }

    // Action 2: Send Message to University regarding specific application
    public function sendMessage(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $app = Application::findOrFail($id);
        if ($app->isArchived()) {
            return redirect()->back()->with('error', 'المعاملة مؤرشفة رسمياً ومغلقة (للاطلاع فقط). لا يمكن إرسال رسائل جديدة.');
        }

        ApplicationMessage::create([
            'application_id' => $app->id,
            'sender_id' => Auth::id() ?? 1,
            'message' => $request->message,
            'is_read' => false,
        ]);

        return redirect()->back()->with('success', 'تم إرسال الرسالة والإشعار بنجاح للجامعة بخصوص الطلب رقم ' . $app->application_no);
    }

    // Action 3: Dedicated Admin Messages Log & Center Page
    public function messagesLog(Request $request)
    {
        $selectedAppId = $request->query('application_id');
        $search = $request->query('search');
        $uniFilter = $request->query('university_id');

        // Query applications that have messages
        $appsQuery = Application::whereHas('messages')
            ->with(['candidate', 'workUniversity', 'messages' => function($q) {
                $q->latest();
            }]);

        if ($uniFilter) {
            $appsQuery->where('work_university_id', $uniFilter);
        }

        if ($search) {
            $appsQuery->where(function($q) use ($search) {
                $q->whereHas('candidate', function($cq) use ($search) {
                    $cq->where('full_name', 'like', "%{$search}%")
                      ->orWhere('national_id', 'like', "%{$search}%");
                })
                ->orWhere('application_no', 'like', "%{$search}%");
            });
        }

        $applicationsList = $appsQuery->get()->sortByDesc(function($app) {
            return optional($app->messages->first())->created_at;
        });

        // Determine selected application
        $selectedApp = null;
        if ($selectedAppId) {
            $selectedApp = Application::with(['candidate', 'workUniversity', 'messages.sender'])->find($selectedAppId);
        }

        if (!$selectedApp && $applicationsList->count() > 0) {
            $selectedApp = Application::with(['candidate', 'workUniversity', 'messages.sender'])->find($applicationsList->first()->id);
        }

        // Mark unread messages as read for selected application
        if ($selectedApp) {
            ApplicationMessage::where('application_id', $selectedApp->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            // Reload fresh messages
            $selectedApp->load(['messages' => function($q) {
                $q->orderBy('created_at', 'asc')->with('sender');
            }]);
        }

        $universities = LookupUniversity::syrianAll();
        $totalMessagesCount = ApplicationMessage::count();
        $unreadCount = ApplicationMessage::where('sender_id', '!=', Auth::id() ?? 1)->where('is_read', false)->count();

        return view('admin.messages.index', compact(
            'applicationsList',
            'selectedApp',
            'universities',
            'selectedAppId',
            'search',
            'uniFilter',
            'totalMessagesCount',
            'unreadCount'
        ));
    }

    /**
     * حذف أي طلب نهائياً من النظام (بأي حالة كانت — قيد الإجراء، مقابلات، إنتاج علمي، مرفوض، مؤرشف...)
     * بحيث تُزال كافة بياناته ومرفقاته ويستطيع المرشح التقديم مجدداً كأنه أول مرة ومن أي جامعة.
     */
    public function destroy(Request $request, $id)
    {
        $app = Application::with('candidate')->findOrFail($id);
        $summary = ApplicationDeletionService::deletePermanently($app);

        $msg = 'تم حذف الطلب رقم (' . $summary['application_no'] . ') للمرشح (' . $summary['candidate_name'] . ') نهائياً من النظام'
            . ($summary['candidate_purged']
                ? '، ويمكن للمرشح الآن التقديم مجدداً كأنه أول مرة ومن أي جامعة.'
                : ' مع الإبقاء على سجلاته السابقة الأخرى إن وجدت.');

        $redirectTo = (string) $request->input('redirect_to', '');
        if ($redirectTo === 'archive') {
            return redirect()->route('admin.archive.index')->with('success', $msg);
        }
        if ($redirectTo === 'applications') {
            return redirect()->route('admin.applications.index')->with('success', $msg);
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '' && (str_contains($referer, '/applications/' . $id) || str_contains($referer, 'application_id=' . $id))) {
            return redirect()->route('admin.applications.index')->with('success', $msg);
        }

        return redirect()->back()->with('success', $msg);
    }
}
