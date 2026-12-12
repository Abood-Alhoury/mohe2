<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LookupUniversity;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use App\Services\AuditLogger;
use App\Services\MonthlyEvaluationStudyExportService;
use App\Services\ShamCashFinanceExportService;
use Illuminate\Http\Request;

class ScientificProductionRewardsController extends Controller
{
    public function __construct(
        private ShamCashFinanceExportService $shamCashExportService,
        private MonthlyEvaluationStudyExportService $monthlyStudyExportService
    ) {}

    public function index(Request $request)
    {
        $month = trim((string) $request->query('month', now()->format('Y-m')));
        $payoutFilter = $request->query('payout_status', 'all'); // all | unpaid | paid
        $uniFilter = (string) $request->query('university_id', '');
        $search = trim((string) $request->query('search', ''));
        $viewTab = in_array($request->query('view', 'finance'), ['finance', 'study'], true)
            ? $request->query('view', 'finance')
            : 'finance';

        $query = $this->buildFilteredQuery($month, $payoutFilter, $uniFilter, $search);
        $records = $query->orderByRaw("CASE WHEN payout_status = 'unpaid' THEN 0 ELSE 1 END")
            ->orderByDesc('evaluated_at')
            ->orderBy('faculty_member_id')
            ->get();

        $summary = [
            'doctors_count' => $records->pluck('faculty_member_id')->unique()->count(),
            'theses_count' => $records->count(),
            'total_amount' => $records->sum('reward_amount'),
            'unpaid_amount' => $records->where('payout_status', 'unpaid')->sum('reward_amount'),
            'paid_amount' => $records->where('payout_status', 'paid')->sum('reward_amount'),
        ];

        // بيانات الدراسة والمتابعة الشهرية (من قيّم ومن لم يقيّم بعد + نتائج التقييمات)
        $studyRows = $this->buildMonthlyStudyQuery($month, $uniFilter, $search)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('evaluated_at')
            ->orderByDesc('sent_at')
            ->orderBy('committee_id')
            ->orderBy('slot_order')
            ->get();

        $studyStats = $this->computeStudyStats($studyRows, $month, $uniFilter);

        // الأشهر المتوفرة في السجل (من التقييمات أو الإرسال)
        $availableMonths = ScientificProductionEvaluator::whereNotNull('reward_month')
            ->distinct()
            ->orderByDesc('reward_month')
            ->pluck('reward_month')
            ->toArray();

        $sentMonths = ScientificProductionEvaluator::whereNotNull('sent_at')
            ->pluck('sent_at')
            ->map(fn($d) => \Carbon\Carbon::parse($d)->format('Y-m'))
            ->unique()
            ->toArray();

        $availableMonths = array_values(array_unique(array_merge([now()->format('Y-m')], $availableMonths, $sentMonths)));
        rsort($availableMonths);

        $universitiesGrouped = LookupUniversity::officialSyrianGrouped();
        $universities = LookupUniversity::officialSyrianFlat();
        $rewardAmountSetting = (int) SiteSetting::get('scientific_production_reward_amount', 300000);
        $secretaryNameSetting = SiteSetting::get('higher_ed_secretary_name', 'الدكتور علي الجاسم');

        return view('admin.scientific_production.rewards.index', compact(
            'records',
            'summary',
            'studyRows',
            'studyStats',
            'viewTab',
            'availableMonths',
            'universitiesGrouped',
            'universities',
            'month',
            'payoutFilter',
            'uniFilter',
            'search',
            'rewardAmountSetting',
            'secretaryNameSetting'
        ));
    }

    /**
     * تأكيد استلام المقيم لمكافأة أطروحة محددة عبر شام كاش
     */
    public function markEvaluationPaid(Request $request, $evaluatorId)
    {
        $request->validate([
            'payout_reference' => 'nullable|string|max:150',
        ]);

        $eval = ScientificProductionEvaluator::where('reward_eligible', true)->findOrFail($evaluatorId);
        $eval->update([
            'payout_status' => 'paid',
            'paid_at' => now(),
            'payout_reference' => trim((string) ($request->payout_reference ?? '')) ?: ('SHAM-' . now()->format('Ymd-His')),
        ]);

        return back()->with('success', "تم تسجيل استلام المكافأة ({$eval->evaluator_name_snapshot} — " . number_format($eval->reward_amount) . " ل.س) عبر شام كاش بنجاح.");
    }

    /**
     * تسجيل تحويل المكافآت عبر شام كاش لمقيم محدد في شهر/فلتر محدد
     */
    public function markDoctorPaid(Request $request)
    {
        $request->validate([
            'faculty_member_id' => 'required|exists:faculty_members,id',
            'month' => 'nullable|string|max:10',
            'payout_reference' => 'nullable|string|max:150',
        ]);

        $query = ScientificProductionEvaluator::where('faculty_member_id', $request->faculty_member_id)
            ->where('reward_eligible', true)
            ->where('payout_status', 'unpaid');

        if ($request->filled('month') && $request->month !== 'all') {
            $query->where('reward_month', $request->month);
        }

        $count = $query->count();
        if ($count === 0) {
            return back()->with('error', 'لا توجد مكافآت غير مدفوعة لهذا المقيم ضمن الفترة المحددة.');
        }

        $total = $query->sum('reward_amount');
        $ref = trim((string) ($request->payout_reference ?? '')) ?: ('SHAM-' . now()->format('Ymd-His'));
        $query->update([
            'payout_status' => 'paid',
            'paid_at' => now(),
            'payout_reference' => $ref,
        ]);

        AuditLogger::record(
            'sp_reward_updated',
            'rewards',
            "صرف مكافآت شام كاش لمقيم (#{$request->faculty_member_id}) عن {$count} تقييم بإجمالي (" . number_format($total) . " ل.س) — مرجع: {$ref}.",
            null,
            ['payout_status' => 'unpaid'],
            ['payout_status' => 'paid', 'count' => $count, 'total_amount' => $total, 'payout_reference' => $ref]
        );

        return back()->with('success', "تم تسجيل صرف مبلغ (" . number_format($total) . " ل.س) عبر شام كاش عن {$count} تقييم بنجاح.");
    }

    /**
     * تسجيل الدفع الجماعي لكافة المستحقات الظاهرة في الفلتر الحالي
     */
    public function bulkPay(Request $request)
    {
        $month = trim((string) $request->input('month', now()->format('Y-m')));
        $uniFilter = $request->input('university_id', '');
        $ref = trim((string) $request->input('payout_reference', '')) ?: ('BATCH-' . now()->format('Ymd'));

        $query = $this->buildFilteredQuery($month, 'unpaid', (string) $uniFilter, '');
        $count = $query->count();
        if ($count === 0) {
            return back()->with('error', 'لا توجد مكافآت غير مصروفة ضمن هذا الشهر.');
        }

        $total = $query->sum('reward_amount');
        $query->update([
            'payout_status' => 'paid',
            'paid_at' => now(),
            'payout_reference' => $ref,
        ]);

        AuditLogger::record(
            'sp_reward_updated',
            'rewards',
            "اعتماد الصرف الجماعي عبر شام كاش لشهر ({$month}) لـ {$count} تقييماً بإجمالي (" . number_format($total) . " ل.س) — مرجع: {$ref}.",
            null,
            ['payout_status' => 'unpaid'],
            ['payout_status' => 'paid', 'month' => $month, 'count' => $count, 'total_amount' => $total, 'payout_reference' => $ref]
        );

        return back()->with('success', "تم اعتماد التحويل الجماعي عبر شام كاش لـ {$count} تقييماً بإجمالي (" . number_format($total) . " ل.س).");
    }

    /**
     * التراجع عن حالة الصرف لتقييم محدد في حال تم تسجيله بالخطأ
     */
    public function markUnpaid($evaluatorId)
    {
        $eval = ScientificProductionEvaluator::findOrFail($evaluatorId);
        $eval->update([
            'payout_status' => 'unpaid',
            'paid_at' => null,
            'payout_reference' => null,
        ]);

        return back()->with('success', 'تم التراجع وإعادة التقييم إلى حالة (بانتظار الصرف).');
    }

    /**
     * تصدير التقرير المالي الشهري لشام كاش بصيغة Excel (.xlsx) مطابقة تماماً لنموذج Transfer Order (صف لكل أطروحة دون دمج + رقم القرار)
     */
    public function exportCsv(Request $request)
    {
        $month = trim((string) $request->query('month', now()->format('Y-m')));
        $payoutFilter = $request->query('payout_status', 'all');
        $uniFilter = $request->query('university_id', '');
        $search = trim((string) $request->query('search', ''));

        $records = $this->buildFilteredQuery($month, $payoutFilter, (string) $uniFilter, $search)
            ->orderBy('faculty_member_id')
            ->orderBy('evaluated_at')
            ->orderBy('committee_id')
            ->get();

        $safeMonth = preg_replace('/[^A-Za-z0-9_-]+/', '_', $month ?: 'all');
        $tmpXlsx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'shamcash_finance_' . uniqid('', true) . '.xlsx';
        $this->shamCashExportService->buildXlsx($records, $month ?: 'all', $tmpXlsx);

        $filename = 'Transfer_Order_ShamCash_' . $safeMonth . '.xlsx';
        return response()->download(
            $tmpXlsx,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * تصدير تقرير الدراسة والمتابعة الشهري بصيغة Excel (.xlsx) مزدوج الأوراق
     * (الورقة 1: ملخص الدراسة الشهرية والتوزيع حسب الجامعة | الورقة 2: تفاصيل من قيّم ومن لم يقيّم ونتائجهم)
     */
    public function exportDetailsCsv(Request $request)
    {
        $month = trim((string) $request->query('month', now()->format('Y-m')));
        $uniFilter = (string) $request->query('university_id', '');
        $search = trim((string) $request->query('search', ''));

        $rows = $this->buildMonthlyStudyQuery($month, $uniFilter, $search)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('evaluated_at')
            ->orderByDesc('sent_at')
            ->orderBy('committee_id')
            ->orderBy('slot_order')
            ->get();

        $studyStats = $this->computeStudyStats($rows, $month, $uniFilter);

        $safeMonth = preg_replace('/[^A-Za-z0-9_-]+/', '_', $month ?: 'all');
        $tmpXlsx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'monthly_study_' . uniqid('', true) . '.xlsx';
        $this->monthlyStudyExportService->buildXlsx($rows, $studyStats, $month ?: 'all', $tmpXlsx);

        $filename = 'Monthly_Evaluation_Study_' . $safeMonth . '.xlsx';
        return response()->download(
            $tmpXlsx,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function buildMonthlyStudyQuery(string $month, string $uniFilter, string $search)
    {
        $q = ScientificProductionEvaluator::with([
            'facultyMember',
            'committee',
            'application.candidate',
            'application.educations.level',
        ])
            ->where('is_active_slot', true)
            ->where('status', '!=', 'apologized');

        if ($month !== '' && $month !== 'all') {
            $q->where(function ($mq) use ($month) {
                $mq->where('reward_month', $month)
                   ->orWhere('sent_at', 'like', $month . '-%')
                   ->orWhereHas('committee', fn($cq) => $cq->where('decision_date', 'like', $month . '-%'));
            });
        }

        if ($uniFilter !== '') {
            $q->whereHas('facultyMember', fn($mq) => $mq->where('university_id', $uniFilter));
        }

        if ($search !== '') {
            $q->where(function ($sq) use ($search) {
                $sq->whereHas('facultyMember', function ($mq) use ($search) {
                    $mq->where('full_name', 'like', "%{$search}%")
                       ->orWhere('national_id', 'like', "%{$search}%");
                })->orWhereHas('application.candidate', fn($cq) => $cq->where('full_name', 'like', "%{$search}%"));
            });
        }

        return $q;
    }

    private function computeStudyStats($studyRows, string $month, string $uniFilter): array
    {
        $apologizedQ = ScientificProductionEvaluator::where('status', 'apologized');
        if ($month !== '' && $month !== 'all') {
            $apologizedQ->where(function ($mq) use ($month) {
                $mq->where('sent_at', 'like', $month . '-%')
                   ->orWhere('updated_at', 'like', $month . '-%');
            });
        }
        if ($uniFilter !== '') {
            $apologizedQ->whereHas('facultyMember', fn($mq) => $mq->where('university_id', $uniFilter));
        }

        $positiveCount = $studyRows->where('status', 'positive')->count();
        $negativeCount = $studyRows->where('status', 'negative')->count();
        $pendingCount = $studyRows->where('status', 'pending')->count();

        return [
            'total_assigned' => $studyRows->count(),
            'evaluated_count' => $positiveCount + $negativeCount,
            'positive_count' => $positiveCount,
            'negative_count' => $negativeCount,
            'pending_count' => $pendingCount,
            'apologized_count' => $apologizedQ->count(),
            'distinct_doctors' => $studyRows->pluck('faculty_member_id')->filter()->unique()->count(),
            'distinct_candidates' => $studyRows->pluck('application_id')->filter()->unique()->count(),
        ];
    }

    /**
     * تحديث إعدادات الإنتاج العلمي (قيمة المكافأة واسم أمين مجلس التعليم العالي)
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'scientific_production_reward_amount' => 'required|numeric|min:0|max:50000000',
            'higher_ed_secretary_name' => 'required|string|max:150',
        ]);

        SiteSetting::set('scientific_production_reward_amount', (string) ((int) $request->scientific_production_reward_amount));
        SiteSetting::set('higher_ed_secretary_name', trim($request->higher_ed_secretary_name));

        return back()->with('success', 'تم تحديث إعدادات المكافأة واسم أمين مجلس التعليم العالي بنجاح.');
    }

    private function buildFilteredQuery(string $month, string $payoutFilter, string $uniFilter, string $search)
    {
        $q = ScientificProductionEvaluator::with([
            'facultyMember',
            'committee',
            'application.candidate',
        ])->where('reward_eligible', true);

        if ($month !== '' && $month !== 'all') {
            $q->where('reward_month', $month);
        }
        if (in_array($payoutFilter, ['unpaid', 'paid'], true)) {
            $q->where('payout_status', $payoutFilter);
        }
        if ($uniFilter !== '') {
            $q->whereHas('facultyMember', fn($mq) => $mq->where('university_id', $uniFilter));
        }
        if ($search !== '') {
            $q->whereHas('facultyMember', function ($mq) use ($search) {
                $mq->where('full_name', 'like', "%{$search}%")
                   ->orWhere('national_id', 'like', "%{$search}%")
                   ->orWhere('sham_cash_account', 'like', "%{$search}%")
                   ->orWhere('phone_raw', 'like', "%{$search}%");
            });
        }

        return $q;
    }
}
