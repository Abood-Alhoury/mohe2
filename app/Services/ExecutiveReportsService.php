<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationRequestType;
use App\Models\ApplicationStatus;
use App\Models\FacultyMember;
use App\Models\LookupUniversity;
use App\Models\ScientificProductionCommittee;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * خدمة تجميع وتحليل البيانات الإحصائية وإصدار التقارير التنفيذية لمركز التقارير الوزارية.
 */
class ExecutiveReportsService
{
    public const REPORT_TYPES = [
        'summary' => 'تقرير طلبات الجامعات والإنتاج العلمي',
        'faculty' => 'تقرير أعضاء الهيئة التدريسية والمقيّمين',
    ];

    public const ARCHIVE_REPORT_NAMES = self::REPORT_TYPES;

    /**
     * تحويل الأرقام إلى الصيغة الهندية العربية الرسمية أو الإبقاء عليها أوروبية.
     */
    public static function formatDigits(string|int|float|null $value, string $numerals = 'hindi'): string
    {
        $str = (string) ($value ?? '');
        if ($numerals !== 'hindi') {
            return $str;
        }
        return strtr($str, [
            '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
            '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
        ]);
    }

    public static function formatNumber(int|float|null $num, string $numerals = 'hindi', int $decimals = 0): string
    {
        $formatted = number_format((float) ($num ?? 0), $decimals, $decimals > 0 ? '٫' : '.', ',');
        return self::formatDigits($formatted, $numerals);
    }

    /**
     * استخراج وتطبيع فلاتر مركز التقارير البسيطة من الطلب الحالي.
     */
    public function parseFilters(Request $request): array
    {
        $rawType = (string) $request->get('report_type', 'summary');
        $reportType = $rawType === 'faculty' ? 'faculty' : 'summary';

        $universityId = $request->integer('university_id');
        $faculty = trim((string) $request->get('faculty', ''));
        $year = trim((string) $request->get('year', 'all'));
        $month = trim((string) $request->get('month', 'all'));
        $requestType = trim((string) $request->get('request_type', 'all'));
        $facultyScope = in_array($request->get('faculty_scope'), ['all', 'evaluated_only', 'active_only'], true)
            ? (string) $request->get('faculty_scope')
            : 'all';
        $onlyWithApps = $request->boolean('only_with_apps', false);
        $numerals = $request->get('numerals') === 'arabic' ? 'arabic' : 'hindi';
        $orientation = $request->get('orientation') === 'landscape' ? 'landscape' : 'portrait';
        $fontKey = trim((string) $request->get('font', SiteSetting::get('decision_font_family', 'ibm_plex_arabic')));
        $fonts = SiteSetting::decisionFonts();
        if (!isset($fonts[$fontKey])) {
            $fontKey = 'ibm_plex_arabic';
        }

        return [
            'report_type'    => $reportType,
            'report_title'   => self::REPORT_TYPES[$reportType],
            'university_id'  => $universityId > 0 ? $universityId : null,
            'faculty'        => $faculty,
            'year'           => $year !== '' ? $year : 'all',
            'month'          => $month !== '' ? $month : 'all',
            'request_type'   => $requestType !== '' ? $requestType : 'all',
            'faculty_scope'  => $facultyScope,
            'only_with_apps' => $onlyWithApps,
            'numerals'       => $numerals,
            'orientation'    => $orientation,
            'font'           => $fontKey,
        ];
    }

    /**
     * بناء حزمة البيانات الكاملة لواجهة مركز التقارير وللتصدير بصيغة PDF/Excel.
     */
    public function buildReportPayload(array $filters, bool $limitFacultyForUi = true): array
    {
        $statusMap = ApplicationStatus::pluck('name', 'id')->toArray();
        $typeMap = ApplicationRequestType::pluck('name', 'id')->toArray();

        $universitiesGrouped = LookupUniversity::archiveFilterGrouped();
        $selectedUniversity = $filters['university_id'] ? LookupUniversity::find($filters['university_id']) : null;

        // جلب طلبات التعادل المطابقة للفلاتر الأساسية
        $appsQuery = Application::with(['candidate', 'workUniversity', 'latestDecision', 'decisions']);
        if ($filters['university_id']) {
            $appsQuery->where('work_university_id', $filters['university_id']);
        }
        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $appsQuery->whereYear('created_at', (int) $filters['year']);
        }
        if ($filters['month'] !== 'all' && is_numeric($filters['month'])) {
            $appsQuery->whereMonth('created_at', (int) $filters['month']);
        }
        if ($filters['request_type'] !== 'all') {
            $reqTypeId = (int) $filters['request_type'];
            $reqTypeName = $typeMap[$reqTypeId] ?? '';
            $appsQuery->where(function ($q) use ($reqTypeId, $reqTypeName) {
                $q->where('request_type', $reqTypeId);
                if ($reqTypeName !== '') {
                    $q->orWhere('request_type', $reqTypeName);
                }
            });
        }

        $allMatchedApps = $appsQuery->latest('id')->get()->map(function (Application $app) use ($statusMap, $typeMap) {
            $rawStatus = $app->getRawOriginal('status');
            $rawType = $app->getRawOriginal('request_type');
            $app->resolved_status_id = is_numeric($rawStatus) ? (int) $rawStatus : (int) (array_search($rawStatus, $statusMap, true) ?: 0);
            $app->resolved_status_name = is_numeric($rawStatus) ? ($statusMap[(int) $rawStatus] ?? (string) $rawStatus) : (string) $rawStatus;
            $app->resolved_type_id = is_numeric($rawType) ? (int) $rawType : (int) (array_search($rawType, $typeMap, true) ?: 0);
            $app->resolved_type_name = is_numeric($rawType) ? ($typeMap[(int) $rawType] ?? (string) $rawType) : (string) $rawType;
            return $app;
        });

        $submittedApps = $allMatchedApps->filter(fn ($a) => $a->resolved_status_name !== 'مسودة')->values();
        $draftsCount = $allMatchedApps->count() - $submittedApps->count();

        $totalSubmitted = $submittedApps->count();
        $issuedCount = $submittedApps->filter(fn ($a) => $a->resolved_status_name === 'تم الصدور')->count();
        $rejectedCount = $submittedApps->filter(fn ($a) => $a->resolved_status_name === 'مرفوض')->count();
        $inProgressCount = max(0, $totalSubmitted - $issuedCount - $rejectedCount);
        $completionRate = $totalSubmitted > 0 ? round((($issuedCount + $rejectedCount) / $totalSubmitted) * 100, 1) : 0.0;

        // 1. توزيع الحالات الرسمي
        $officialStatuses = [
            'تحت التدقيق الأولي'     => 'fa-magnifying-glass',
            'بانتظار الوثائق'       => 'fa-hourglass-half',
            'لجنة عامة'             => 'fa-users-rectangle',
            'بانتظار لجنة إنتاج علمي' => 'fa-flask',
            'بانتظار المقابلة'       => 'fa-user-tie',
            'بانتظار إصدار القرار'   => 'fa-stamp',
            'تم الصدور'             => 'fa-circle-check',
            'مرفوض'                 => 'fa-ban',
            'معلق'                  => 'fa-pause-circle',
        ];
        $statusCounts = $submittedApps->countBy('resolved_status_name');
        if (($statusCounts['جديد'] ?? 0) > 0) {
            $officialStatuses = ['جديد' => 'fa-file-circle-plus'] + $officialStatuses;
        }
        $statusBreakdown = [];
        foreach ($officialStatuses as $stName => $stIcon) {
            $cnt = (int) ($statusCounts[$stName] ?? 0);
            $statusBreakdown[$stName] = [
                'count' => $cnt,
                'icon'  => $stIcon,
                'pct'   => $totalSubmitted > 0 ? round(($cnt / $totalSubmitted) * 100, 1) : 0,
            ];
        }

        // 2. توزيع المسارات الأكاديمية الـ 6 المعتمدة
        $typeIdByName = array_flip($typeMap);
        $trackCatalog = [
            'syrian_phd'          => ['db_name' => 'دكتورة داخلي', 'label' => 'دكتوراه داخلية (جامعة سورية)', 'short' => 'دكتوراه داخلية'],
            'foreign_phd'         => ['db_name' => 'دكتورة خارجية', 'label' => 'دكتوراه خارجية (غير سورية)', 'short' => 'دكتوراه خارجية'],
            'syrian_master_theo'  => ['db_name' => 'ماجستير داخلي - نظري', 'label' => 'ماجستير داخلي - نظري', 'short' => 'ماجستير داخلي نظري'],
            'syrian_master_app'   => ['db_name' => 'ماجستير داخلي - تطبيقي', 'label' => 'ماجستير داخلي - تطبيقي', 'short' => 'ماجستير داخلي تطبيقي'],
            'foreign_master_app'  => ['db_name' => 'ماجستير خارجي - تطبيقي', 'label' => 'ماجستير خارجي - تطبيقي', 'short' => 'ماجستير خارجي تطبيقي'],
            'faculty_perm'        => ['db_name' => 'عضو هيئة تدريسية - سماح', 'label' => 'عضو هيئة تدريسية - سماح بالتدريس', 'short' => 'سماح بالتدريس'],
        ];
        $typeBreakdown = [];
        foreach ($trackCatalog as $trackKey => $meta) {
            $matched = $submittedApps->filter(fn ($a) => $a->resolved_type_name === $meta['db_name']);
            $cnt = $matched->count();
            $issuedT = $matched->filter(fn ($a) => $a->resolved_status_name === 'تم الصدور')->count();
            $rejectedT = $matched->filter(fn ($a) => $a->resolved_status_name === 'مرفوض')->count();
            $typeBreakdown[] = [
                'key'         => $trackKey,
                'id'          => $typeIdByName[$meta['db_name']] ?? null,
                'label'       => $meta['label'],
                'short'       => $meta['short'],
                'count'       => $cnt,
                'issued'      => $issuedT,
                'rejected'    => $rejectedT,
                'in_progress' => max(0, $cnt - $issuedT - $rejectedT),
                'pct'         => $totalSubmitted > 0 ? round(($cnt / $totalSubmitted) * 100, 1) : 0,
            ];
        }

        // 3. السلسلة الشهرية (1..12) للطلبات المسجلة
        $monthNames = [
            1 => 'كانون الثاني', 2 => 'شباط', 3 => 'آذار', 4 => 'نيسان',
            5 => 'أيار', 6 => 'حزيران', 7 => 'تموز', 8 => 'آب',
            9 => 'أيلول', 10 => 'تشرين الأول', 11 => 'تشرين الثاني', 12 => 'كانون الأول',
        ];
        $monthlySeries = [];
        for ($m = 1; $m <= 12; $m++) {
            $mApps = $submittedApps->filter(fn ($a) => $a->created_at && (int) $a->created_at->format('n') === $m);
            $monthlySeries[] = [
                'month_num' => $m,
                'name'      => $monthNames[$m],
                'total'     => $mApps->count(),
                'issued'    => $mApps->filter(fn ($a) => $a->resolved_status_name === 'تم الصدور')->count(),
                'rejected'  => $mApps->filter(fn ($a) => $a->resolved_status_name === 'مرفوض')->count(),
            ];
        }

        // 4. مصفوفة الجامعات التفصيلية (حسب كل جامعة × 7 مسارات × الحالات)
        $universityMatrix = $this->buildUniversityMatrix($universitiesGrouped, $submittedApps, $allMatchedApps, $filters, $typeMap);

        // 5. بيانات أعضاء الهيئة التدريسية ونشاط التقييم العلمي (مع الكليات المتاحة)
        $facultyReport = $this->buildFacultyReportData($filters, $limitFacultyForUi);

        // 6. تقرير الإنتاج العلمي والتظلمات والاعتذارات
        $spReport = $this->buildScientificProductionReport($filters);

        // 7. التقرير المالي ومكافآت شام كاش
        $financialReport = $this->buildFinancialReport($filters);

        // 8. تقرير القرارات الصادرة والمقابلات الشفهية
        $decisionsInterviewsReport = $this->buildDecisionsAndInterviewsReport($submittedApps, $filters);

        // السنوات المتاحة في الفلتر
        $appYears = Application::selectRaw("DISTINCT strftime('%Y', created_at) as y")
            ->whereNotNull('created_at')
            ->pluck('y')
            ->filter()
            ->map(fn ($y) => (int) $y);
        $years = $appYears->merge(range((int) date('Y'), 2023))->unique()->sortDesc()->values();

        return [
            'filters'                   => $filters,
            'universitiesGrouped'       => $universitiesGrouped,
            'selectedUniversity'        => $selectedUniversity,
            'typeCatalog'               => $typeMap,
            'years'                     => $years,
            'monthNames'                => $monthNames,
            'totalApps'                 => $totalSubmitted,
            'draftsCount'               => $draftsCount,
            'issuedCount'               => $issuedCount,
            'rejectedCount'             => $rejectedCount,
            'inProgressCount'           => $inProgressCount,
            'completionRate'            => $completionRate,
            'statusBreakdown'           => $statusBreakdown,
            'typeBreakdown'             => $typeBreakdown,
            'monthlySeries'             => $monthlySeries,
            'universityMatrix'          => $universityMatrix,
            'facultyReport'             => $facultyReport,
            'spReport'                  => $spReport,
            'financialReport'           => $financialReport,
            'decisionsInterviewsReport' => $decisionsInterviewsReport,
            'officials'                 => SiteSetting::officials(),
            'fontConfig'                => SiteSetting::decisionFontConfig($filters['font']),
        ];
    }

    /**
     * بناء مصفوفة تفصيلية لكل جامعة توضح إجمالي الطلبات وتوزعها على الدرجات السبع وحالات البت.
     */
    private function buildUniversityMatrix(
        array $universitiesGrouped,
        Collection $submittedApps,
        Collection $allMatchedApps,
        array $filters,
        array $typeMap
    ): array {
        $rows = [];
        $facultyCountsByUni = FacultyMember::select('university_id', DB::raw('count(*) as cnt'))
            ->groupBy('university_id')
            ->pluck('cnt', 'university_id');

        $spAppIdsWithCommittee = ScientificProductionCommittee::query()
            ->pluck('application_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        $isSpApp = static function (Application $a) use ($spAppIdsWithCommittee): bool {
            return $a->resolved_status_name === 'بانتظار لجنة إنتاج علمي'
                || isset($spAppIdsWithCommittee[(int) $a->id]);
        };

        $seenIds = [];
        foreach ($universitiesGrouped as $groupLabel => $groupUnis) {
            foreach ($groupUnis as $uni) {
                if (isset($seenIds[$uni->id])) {
                    continue;
                }
                if ($filters['university_id'] && (int) $filters['university_id'] !== (int) $uni->id) {
                    continue;
                }
                $seenIds[$uni->id] = true;

                $uApps = $submittedApps->where('work_university_id', $uni->id);
                $uAll = $allMatchedApps->where('work_university_id', $uni->id);
                $total = $uApps->count();

                if ($filters['only_with_apps'] && $total === 0) {
                    continue;
                }

                $countTypeName = fn (string $dbName) => $uApps->filter(
                    fn ($a) => $a->resolved_type_name === $dbName
                )->count();

                $syPhd = $countTypeName('دكتورة داخلي');
                $forPhd = $countTypeName('دكتورة خارجية');
                $syMaTheo = $countTypeName('ماجستير داخلي - نظري');
                $syMaApp = $countTypeName('ماجستير داخلي - تطبيقي');
                $forMaApp = $countTypeName('ماجستير خارجي - تطبيقي');
                $forMaTotal = $uApps->filter(
                    fn ($a) => str_contains($a->resolved_type_name, 'ماجستير') && (str_contains($a->resolved_type_name, 'خارجي') || str_contains($a->resolved_type_name, 'غير سوري'))
                )->count();
                $spCount = $uApps->filter($isSpApp)->count();

                $issued = $uApps->filter(fn ($a) => $a->resolved_status_name === 'تم الصدور')->count();
                $rejected = $uApps->filter(fn ($a) => $a->resolved_status_name === 'مرفوض')->count();
                $inProg = max(0, $total - $issued - $rejected);

                $rows[] = [
                    'university_id'       => $uni->id,
                    'university_name'     => $uni->official_label ?? $uni->name,
                    'group_label'         => $groupLabel,
                    'total'               => $total,
                    'drafts'              => max(0, $uAll->count() - $total),
                    'syrian_phd'          => $syPhd,
                    'foreign_phd'         => $forPhd,
                    'phd_total'           => $syPhd + $forPhd,
                    'syrian_master_theo'  => $syMaTheo,
                    'syrian_master_app'   => $syMaApp,
                    'syrian_master_total' => $syMaTheo + $syMaApp,
                    'foreign_master_app'  => $forMaApp,
                    'foreign_master_total'=> $forMaTotal,
                    'faculty_perm'        => $countTypeName('عضو هيئة تدريسية - سماح'),
                    'sp_applications'     => $spCount,
                    'issued'              => $issued,
                    'rejected'            => $rejected,
                    'in_progress'         => $inProg,
                    'faculty_members'     => (int) ($facultyCountsByUni[$uni->id] ?? 0),
                ];
            }
        }

        // تضمين أي جامعة/مؤسسة وردت لها طلبات خارج القائمة المجمعة ضماناً لعدم إسقاط أي سجل
        $missingUniIds = $submittedApps->pluck('work_university_id')
            ->filter()
            ->unique()
            ->reject(fn ($id) => isset($seenIds[(int) $id]))
            ->when($filters['university_id'], fn ($c) => $c->filter(fn ($id) => (int) $id === (int) $filters['university_id']));

        if ($missingUniIds->isNotEmpty()) {
            foreach (LookupUniversity::whereIn('id', $missingUniIds->values())->get() as $extraUni) {
                $uApps = $submittedApps->where('work_university_id', $extraUni->id);
                $uAll = $allMatchedApps->where('work_university_id', $extraUni->id);
                $total = $uApps->count();
                if ($filters['only_with_apps'] && $total === 0) {
                    continue;
                }
                $countTypeName = fn (string $dbName) => $uApps->filter(fn ($a) => $a->resolved_type_name === $dbName)->count();
                $syPhd = $countTypeName('دكتورة داخلي');
                $forPhd = $countTypeName('دكتورة خارجية');
                $syMaTheo = $countTypeName('ماجستير داخلي - نظري');
                $syMaApp = $countTypeName('ماجستير داخلي - تطبيقي');
                $forMaApp = $countTypeName('ماجستير خارجي - تطبيقي');
                $forMaTotal = $uApps->filter(
                    fn ($a) => str_contains($a->resolved_type_name, 'ماجستير') && (str_contains($a->resolved_type_name, 'خارجي') || str_contains($a->resolved_type_name, 'غير سوري'))
                )->count();
                $spCount = $uApps->filter($isSpApp)->count();
                $issued = $uApps->filter(fn ($a) => $a->resolved_status_name === 'تم الصدور')->count();
                $rejected = $uApps->filter(fn ($a) => $a->resolved_status_name === 'مرفوض')->count();
                $rows[] = [
                    'university_id'       => $extraUni->id,
                    'university_name'     => $extraUni->name,
                    'group_label'         => 'جهات ومؤسسات أخرى',
                    'total'               => $total,
                    'drafts'              => max(0, $uAll->count() - $total),
                    'syrian_phd'          => $syPhd,
                    'foreign_phd'         => $forPhd,
                    'phd_total'           => $syPhd + $forPhd,
                    'syrian_master_theo'  => $syMaTheo,
                    'syrian_master_app'   => $syMaApp,
                    'syrian_master_total' => $syMaTheo + $syMaApp,
                    'foreign_master_app'  => $forMaApp,
                    'foreign_master_total'=> $forMaTotal,
                    'faculty_perm'        => $countTypeName('عضو هيئة تدريسية - سماح'),
                    'sp_applications'     => $spCount,
                    'issued'              => $issued,
                    'rejected'            => $rejected,
                    'in_progress'         => max(0, $total - $issued - $rejected),
                    'faculty_members'     => (int) ($facultyCountsByUni[$extraUni->id] ?? 0),
                ];
            }
        }

        usort($rows, static function ($a, $b) {
            if ($a['total'] !== $b['total']) {
                return $b['total'] <=> $a['total'];
            }
            return $b['faculty_members'] <=> $a['faculty_members'];
        });

        $totals = [
            'total'               => array_sum(array_column($rows, 'total')),
            'drafts'              => array_sum(array_column($rows, 'drafts')),
            'syrian_phd'          => array_sum(array_column($rows, 'syrian_phd')),
            'foreign_phd'         => array_sum(array_column($rows, 'foreign_phd')),
            'phd_total'           => array_sum(array_column($rows, 'phd_total')),
            'syrian_master_theo'  => array_sum(array_column($rows, 'syrian_master_theo')),
            'syrian_master_app'   => array_sum(array_column($rows, 'syrian_master_app')),
            'syrian_master_total' => array_sum(array_column($rows, 'syrian_master_total')),
            'foreign_master_app'  => array_sum(array_column($rows, 'foreign_master_app')),
            'foreign_master_total'=> array_sum(array_column($rows, 'foreign_master_total')),
            'faculty_perm'        => array_sum(array_column($rows, 'faculty_perm')),
            'sp_applications'     => array_sum(array_column($rows, 'sp_applications')),
            'issued'              => array_sum(array_column($rows, 'issued')),
            'rejected'            => array_sum(array_column($rows, 'rejected')),
            'in_progress'         => array_sum(array_column($rows, 'in_progress')),
            'faculty_members'     => array_sum(array_column($rows, 'faculty_members')),
        ];

        return [
            'rows'   => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * تقرير أعضاء الهيئة التدريسية ونشاط التقييم العلمي حسب الجامعة والكلية.
     */
    private function buildFacultyReportData(array $filters, bool $limitForUi): array
    {
        $facultiesQuery = FacultyMember::query()->select('faculty')->whereNotNull('faculty')->where('faculty', '!=', '');
        if ($filters['university_id']) {
            $facultiesQuery->where('university_id', $filters['university_id']);
        }
        $availableFaculties = $facultiesQuery->distinct()->orderBy('faculty')->pluck('faculty');

        $evalSub = DB::table('scientific_production_evaluators')
            ->select(
                'faculty_member_id',
                DB::raw("COUNT(*) as total_slots"),
                DB::raw("SUM(CASE WHEN status != 'apologized' THEN 1 ELSE 0 END) as active_assignments"),
                DB::raw("SUM(CASE WHEN status IN ('positive', 'negative') THEN 1 ELSE 0 END) as evaluated_count"),
                DB::raw("SUM(CASE WHEN status = 'positive' THEN 1 ELSE 0 END) as positive_count"),
                DB::raw("SUM(CASE WHEN status = 'negative' THEN 1 ELSE 0 END) as negative_count"),
                DB::raw("SUM(CASE WHEN status = 'pending' AND is_active_slot = 1 THEN 1 ELSE 0 END) as pending_count"),
                DB::raw("SUM(CASE WHEN status = 'apologized' THEN 1 ELSE 0 END) as apologized_count"),
                DB::raw("SUM(CASE WHEN reward_eligible = 1 THEN COALESCE(reward_amount, 0) ELSE 0 END) as total_reward_syp"),
                DB::raw("SUM(CASE WHEN reward_eligible = 1 AND payout_status = 'paid' THEN COALESCE(reward_amount, 0) ELSE 0 END) as paid_reward_syp"),
                DB::raw("AVG(CASE WHEN sent_at IS NOT NULL AND evaluated_at IS NOT NULL THEN julianday(evaluated_at) - julianday(sent_at) ELSE NULL END) as avg_days")
            )
            ->whereNotNull('faculty_member_id');

        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $yr = (string) (int) $filters['year'];
            $evalSub->whereRaw("strftime('%Y', COALESCE(sent_at, evaluated_at, created_at)) = ?", [$yr]);
        }
        if ($filters['month'] !== 'all' && is_numeric($filters['month'])) {
            $mo = str_pad((string) (int) $filters['month'], 2, '0', STR_PAD_LEFT);
            $evalSub->whereRaw("strftime('%m', COALESCE(sent_at, evaluated_at, created_at)) = ?", [$mo]);
        }
        $evalSub->groupBy('faculty_member_id');

        $memberQuery = FacultyMember::query()
            ->leftJoinSub($evalSub, 'ev', fn ($j) => $j->on('faculty_members.id', '=', 'ev.faculty_member_id'))
            ->select([
                'faculty_members.id',
                'faculty_members.university_id',
                'faculty_members.university_name',
                'faculty_members.full_name',
                'faculty_members.academic_rank',
                'faculty_members.faculty',
                'faculty_members.department',
                'faculty_members.specialization',
                'faculty_members.exact_specialization',
                'faculty_members.current_status',
                'faculty_members.is_active_for_evaluation',
                'faculty_members.phone_raw',
                'faculty_members.sham_cash_account',
                DB::raw('COALESCE(ev.active_assignments, 0) as active_assignments'),
                DB::raw('COALESCE(ev.evaluated_count, 0) as evaluated_count'),
                DB::raw('COALESCE(ev.positive_count, 0) as positive_count'),
                DB::raw('COALESCE(ev.negative_count, 0) as negative_count'),
                DB::raw('COALESCE(ev.pending_count, 0) as pending_count'),
                DB::raw('COALESCE(ev.apologized_count, 0) as apologized_count'),
                DB::raw('COALESCE(ev.total_reward_syp, 0) as total_reward_syp'),
                DB::raw('COALESCE(ev.paid_reward_syp, 0) as paid_reward_syp'),
                DB::raw('ev.avg_days as avg_days'),
            ]);

        if ($filters['university_id']) {
            $memberQuery->where('faculty_members.university_id', $filters['university_id']);
        }
        if ($filters['faculty'] !== '') {
            $memberQuery->where('faculty_members.faculty', $filters['faculty']);
        }
        if ($filters['faculty_scope'] === 'evaluated_only') {
            $memberQuery->whereRaw('COALESCE(ev.active_assignments, 0) > 0');
        } elseif ($filters['faculty_scope'] === 'active_only') {
            $memberQuery->where('faculty_members.is_active_for_evaluation', true);
        }

        $totalMembersMatched = (clone $memberQuery)->count();

        // ملخصات إجمالية للكادر المطابق بدون الاقتطاع
        $summaryRow = (clone $memberQuery)->toBase()->select([])->selectRaw('
            COUNT(*) as total_members,
            SUM(CASE WHEN faculty_members.is_active_for_evaluation = 1 THEN 1 ELSE 0 END) as eligible_members,
            SUM(CASE WHEN COALESCE(ev.active_assignments, 0) > 0 THEN 1 ELSE 0 END) as members_assigned,
            SUM(CASE WHEN COALESCE(ev.evaluated_count, 0) > 0 THEN 1 ELSE 0 END) as members_evaluated,
            SUM(COALESCE(ev.active_assignments, 0)) as sum_assignments,
            SUM(COALESCE(ev.evaluated_count, 0)) as sum_evaluated,
            SUM(COALESCE(ev.positive_count, 0)) as sum_positive,
            SUM(COALESCE(ev.negative_count, 0)) as sum_negative,
            SUM(COALESCE(ev.pending_count, 0)) as sum_pending,
            SUM(COALESCE(ev.apologized_count, 0)) as sum_apologized,
            SUM(COALESCE(ev.total_reward_syp, 0)) as sum_rewards_syp,
            SUM(COALESCE(ev.paid_reward_syp, 0)) as sum_paid_syp
        ')->first();

        $rankQuery = FacultyMember::query()
            ->select('academic_rank', DB::raw('count(*) as cnt'))
            ->when($filters['university_id'], fn ($q) => $q->where('university_id', $filters['university_id']))
            ->when($filters['faculty'] !== '', fn ($q) => $q->where('faculty', $filters['faculty']))
            ->groupBy('academic_rank')
            ->orderByDesc('cnt')
            ->get();

        $facultySummaryByUni = FacultyMember::query()
            ->leftJoinSub($evalSub, 'ev', fn ($j) => $j->on('faculty_members.id', '=', 'ev.faculty_member_id'))
            ->select(
                'faculty_members.university_name',
                DB::raw('MAX(faculty_members.university_id) as university_id'),
                DB::raw('COUNT(*) as total_members'),
                DB::raw('SUM(CASE WHEN faculty_members.is_active_for_evaluation = 1 THEN 1 ELSE 0 END) as eligible_members'),
                DB::raw('SUM(COALESCE(ev.active_assignments, 0)) as total_assigned'),
                DB::raw('SUM(COALESCE(ev.evaluated_count, 0)) as total_evaluated'),
                DB::raw('SUM(COALESCE(ev.total_reward_syp, 0)) as total_rewards')
            )
            ->when($filters['university_id'], fn ($q) => $q->where('faculty_members.university_id', $filters['university_id']))
            ->groupBy('faculty_members.university_name')
            ->orderByDesc('total_evaluated')
            ->orderByDesc('total_members')
            ->get();

        $orderedQuery = $memberQuery
            ->orderByDesc('evaluated_count')
            ->orderByDesc('active_assignments')
            ->orderBy('faculty_members.university_name')
            ->orderBy('faculty_members.faculty')
            ->orderBy('faculty_members.full_name');

        if ($limitForUi) {
            $orderedQuery->limit(150);
        }

        $members = $orderedQuery->get();

        return [
            'available_faculties' => $availableFaculties,
            'total_matched'       => $totalMembersMatched,
            'showing_limited'     => $limitForUi && $totalMembersMatched > 150,
            'summary'             => [
                'total_members'     => (int) ($summaryRow->total_members ?? 0),
                'eligible_members'  => (int) ($summaryRow->eligible_members ?? 0),
                'members_assigned'  => (int) ($summaryRow->members_assigned ?? 0),
                'members_evaluated' => (int) ($summaryRow->members_evaluated ?? 0),
                'sum_assignments'   => (int) ($summaryRow->sum_assignments ?? 0),
                'sum_evaluated'     => (int) ($summaryRow->sum_evaluated ?? 0),
                'sum_positive'      => (int) ($summaryRow->sum_positive ?? 0),
                'sum_negative'      => (int) ($summaryRow->sum_negative ?? 0),
                'sum_pending'       => (int) ($summaryRow->sum_pending ?? 0),
                'sum_apologized'    => (int) ($summaryRow->sum_apologized ?? 0),
                'sum_rewards_syp'   => (int) ($summaryRow->sum_rewards_syp ?? 0),
                'sum_paid_syp'      => (int) ($summaryRow->sum_paid_syp ?? 0),
            ],
            'rank_breakdown'      => $rankQuery,
            'by_university'       => $facultySummaryByUni,
            'members'             => $members,
        ];
    }

    /**
     * إحصائيات لجان فحص الإنتاج العلمي والتظلمات والاعتذارات.
     */
    private function buildScientificProductionReport(array $filters): array
    {
        $commQuery = ScientificProductionCommittee::with([
            'application.candidate',
            'application.workUniversity',
            'evaluators.facultyMember',
        ]);

        if ($filters['university_id']) {
            $commQuery->whereHas('application', fn ($q) => $q->where('work_university_id', $filters['university_id']));
        }
        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $yr = (int) $filters['year'];
            $commQuery->where(function ($q) use ($yr) {
                $q->whereYear('decision_date', $yr)
                  ->orWhere(fn ($fb) => $fb->whereNull('decision_date')->whereYear('created_at', $yr));
            });
        }
        if ($filters['month'] !== 'all' && is_numeric($filters['month'])) {
            $mo = (int) $filters['month'];
            $commQuery->where(function ($q) use ($mo) {
                $q->whereMonth('decision_date', $mo)
                  ->orWhere(fn ($fb) => $fb->whereNull('decision_date')->whereMonth('created_at', $mo));
            });
        }

        $committees = $commQuery->latest('id')->get();
        $allEvals = $committees->flatMap(fn ($c) => $c->evaluators);

        $firstRoundCount = $committees->where('round_number', 1)->count();
        $appealRoundCount = $committees->where('round_number', '>', 1)->count();
        $approvedCount = $committees->where('status', 'approved')->count();
        $rejectedCount = $committees->where('status', 'rejected')->count();
        $pendingCount = $committees->filter(fn ($c) => !in_array($c->status, ['approved', 'rejected', 'superseded'], true))->count();

        $topSpecs = $committees
            ->groupBy(fn ($c) => trim((string) ($c->candidate_specialization ?: 'غير محدد')))
            ->map(fn ($items, $spec) => ['spec' => $spec, 'count' => $items->count()])
            ->sortByDesc('count')
            ->take(10)
            ->values();

        return [
            'total_committees'  => $committees->count(),
            'first_round_count' => $firstRoundCount,
            'appeal_count'      => $appealRoundCount,
            'approved_count'    => $approvedCount,
            'rejected_count'    => $rejectedCount,
            'pending_count'     => $pendingCount,
            'total_slots'       => $allEvals->count(),
            'evaluated_slots'   => $allEvals->whereIn('status', ['positive', 'negative'])->count(),
            'positive_slots'    => $allEvals->where('status', 'positive')->count(),
            'negative_slots'    => $allEvals->where('status', 'negative')->count(),
            'apologized_slots'  => $allEvals->where('status', 'apologized')->count(),
            'pending_slots'     => $allEvals->where('status', 'pending')->where('is_active_slot', true)->count(),
            'top_specs'         => $topSpecs,
            'committees'        => $committees->take(60),
        ];
    }

    /**
     * تقرير المكافآت المالية المعتمدة للمقيمين وحالة الصرف عبر شام كاش.
     */
    private function buildFinancialReport(array $filters): array
    {
        $evalQuery = ScientificProductionEvaluator::with(['facultyMember', 'committee.application.candidate'])
            ->where('reward_eligible', true);

        if ($filters['university_id']) {
            $evalQuery->whereHas('facultyMember', fn ($q) => $q->where('university_id', $filters['university_id']));
        }
        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $yr = (string) (int) $filters['year'];
            $evalQuery->where(function ($q) use ($yr) {
                $q->where('reward_month', 'like', $yr . '-%')
                  ->orWhereYear('evaluated_at', (int) $yr);
            });
        }
        if ($filters['month'] !== 'all' && is_numeric($filters['month'])) {
            $mo = str_pad((string) (int) $filters['month'], 2, '0', STR_PAD_LEFT);
            $evalQuery->where(function ($q) use ($mo) {
                $q->where('reward_month', 'like', '%-' . $mo)
                  ->orWhereMonth('evaluated_at', (int) $mo);
            });
        }

        $items = $evalQuery->latest('evaluated_at')->get();
        $paidItems = $items->where('payout_status', 'paid');
        $unpaidItems = $items->where('payout_status', '!=', 'paid');

        $missingShamCashCount = $items->filter(fn ($it) => trim((string) ($it->facultyMember?->sham_cash_account ?? '')) === '')->count();

        $byMonth = $items->groupBy(fn ($it) => $it->reward_month ?: ($it->evaluated_at?->format('Y-m') ?? 'غير محدد'))
            ->map(function ($group, $monthKey) {
                return [
                    'month'        => $monthKey,
                    'count'        => $group->count(),
                    'total_amount' => (int) $group->sum('reward_amount'),
                    'paid_amount'  => (int) $group->where('payout_status', 'paid')->sum('reward_amount'),
                    'unpaid_amount'=> (int) $group->where('payout_status', '!=', 'paid')->sum('reward_amount'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        return [
            'total_items'            => $items->count(),
            'total_amount_syp'       => (int) $items->sum('reward_amount'),
            'paid_count'             => $paidItems->count(),
            'paid_amount_syp'        => (int) $paidItems->sum('reward_amount'),
            'unpaid_count'           => $unpaidItems->count(),
            'unpaid_amount_syp'      => (int) $unpaidItems->sum('reward_amount'),
            'missing_sham_cash'      => $missingShamCashCount,
            'by_month'               => $byMonth,
            'items'                  => $items->take(100),
        ];
    }

    /**
     * تقرير القرارات الوزارية الصادرة وسجل المقابلات الشفهية.
     */
    private function buildDecisionsAndInterviewsReport(Collection $submittedApps, array $filters): array
    {
        $decisionsQuery = ApplicationDecision::with(['application.candidate', 'application.workUniversity']);
        if ($filters['university_id']) {
            $decisionsQuery->whereHas('application', fn ($q) => $q->where('work_university_id', $filters['university_id']));
        }
        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $yr = (string) (int) $filters['year'];
            $decisionsQuery->whereRaw("strftime('%Y', COALESCE(decision_date, eligibility_decision_date, created_at)) = ?", [$yr]);
        }
        if ($filters['month'] !== 'all' && is_numeric($filters['month'])) {
            $mo = str_pad((string) (int) $filters['month'], 2, '0', STR_PAD_LEFT);
            $decisionsQuery->whereRaw("strftime('%m', COALESCE(decision_date, eligibility_decision_date, created_at)) = ?", [$mo]);
        }

        $decisions = $decisionsQuery->latest('id')->limit(80)->get();

        $awaitingInterview = $submittedApps->filter(fn ($a) => $a->resolved_status_name === 'بانتظار المقابلة');
        $scheduledInterviews = $awaitingInterview->filter(fn ($a) => !empty($a->interview_date));
        $eligibleAfterInterview = $submittedApps->filter(
            fn ($a) => !empty($a->eligibility_decision_no)
                || in_array($a->resolved_status_name, ['بانتظار إصدار القرار', 'تم الصدور'], true)
        );

        return [
            'decisions_count'          => $decisions->count(),
            'decisions'                => $decisions,
            'awaiting_interview_count' => $awaitingInterview->count(),
            'scheduled_count'          => $scheduledInterviews->count(),
            'passed_interviews_count'  => $eligibleAfterInterview->count(),
            'scheduled_list'           => $scheduledInterviews->take(50),
        ];
    }

    /**
     * توليد ملف PDF تنفيذي فعلي وتحميله للمستخدم بأعلى جودة عرض باللغة العربية والأرقام الهندية.
     */
    public function renderPdfBinary(array $payload): string
    {
        $themeMode = SiteSetting::themeMode();
        $logoPath = file_exists(public_path('assets/syrian_eagle_gold.png'))
            ? public_path('assets/syrian_eagle_gold.png')
            : (file_exists(public_path('assets/report_logo.png'))
                ? public_path('assets/report_logo.png')
                : (file_exists(public_path('assets/logo.jpg')) ? public_path('assets/logo.jpg') : null));
        $logoDataUri = '';
        if ($logoPath && is_file($logoPath)) {
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpeg';
            $logoDataUri = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($logoPath));
        }

        $ibmReg = str_replace('\\', '/', public_path('fonts/IBMPlexSansArabic-Regular.ttf'));
        $ibmBold = str_replace('\\', '/', public_path('fonts/IBMPlexSansArabic-Bold.ttf'));
        $tajawalReg = str_replace('\\', '/', public_path('fonts/Tajawal-Regular.ttf'));

        $localFontFaces = '';
        if (file_exists($ibmReg)) {
            $localFontFaces .= "@font-face{font-family:'IBMPlexArabicLocal';src:url('file:///{$ibmReg}') format('truetype');font-weight:400;}";
        }
        if (file_exists($ibmBold)) {
            $localFontFaces .= "@font-face{font-family:'IBMPlexArabicLocal';src:url('file:///{$ibmBold}') format('truetype');font-weight:700;}";
        }
        if (file_exists($tajawalReg)) {
            $localFontFaces .= "@font-face{font-family:'TajawalLocal';src:url('file:///{$tajawalReg}') format('truetype');font-weight:400;}";
        }

        $html = view('admin.reports.pdf_executive', array_merge($payload, [
            'themeMode'      => $themeMode,
            'logoDataUri'    => $logoDataUri,
            'localFontFaces' => $localFontFaces,
        ]))->render();

        $tmpDir = sys_get_temp_dir();
        $tmpPdf = $tmpDir . DIRECTORY_SEPARATOR . 'mohe_report_' . uniqid('', true) . '.pdf';

        app(ScientificProductionPdfService::class)->renderHtmlToPdf(
            $html,
            $tmpPdf,
            $payload['filters']['orientation'] ?? 'portrait'
        );

        return $tmpPdf;
    }

    /**
     * توليد جدول Excel HTML (UTF-8 RTL) للتقرير المختار حالياً.
     */
    public function streamExcelHtml(array $payload): string
    {
        $filters = $payload['filters'];
        $num = fn ($v) => self::formatDigits((string) $v, $filters['numerals']);
        $themeAccent = SiteSetting::themeMode() === SiteSetting::SITE_THEME_GREEN ? '#094239' : '#18263d';
        $themeGold = SiteSetting::themeMode() === SiteSetting::SITE_THEME_GREEN ? '#b9a779' : '#b8964c';
        $safe = static function ($v): string {
            $s = (string) ($v ?? '');
            if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $s = "'" . $s;
            }
            return e($s);
        };

        $out = "\xEF\xBB\xBF";
        $out .= '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $out .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        $out .= '<style>body{font-family:Tahoma,Arial,sans-serif;direction:rtl;text-align:right;}table{border-collapse:collapse;width:100%;}th{background:' . $themeAccent . ';color:#fff;border:1px solid ' . $themeGold . ';padding:8px 10px;}td{border:1px solid #cbd5e1;padding:6px 10px;}tr:nth-child(even) td{background:#f8fafc;}</style></head><body dir="rtl">';
        $out .= '<h3 style="color:' . $themeAccent . ';">الجمهورية العربية السورية - مجلس التعليم العالي</h3>';
        $out .= '<h4 style="color:' . $themeGold . ';">' . e($filters['report_title']) . ($payload['selectedUniversity'] ? ' — ' . e($payload['selectedUniversity']->name) : '') . '</h4>';

        $type = $filters['report_type'];
        if ($type === 'faculty') {
            $out .= '<table border="1"><thead><tr><th>#</th><th>اسم العضو</th><th>الجامعة</th><th>الكلية</th><th>القسم</th><th>المرتبة</th><th>الاختصاص الدقيق</th><th>التكليفات</th><th>المنجز</th><th>يرقى</th><th>لا يرقى</th><th>المعلق</th><th>الاعتذارات</th><th>المكافآت (ل.س)</th></tr></thead><tbody>';
            foreach ($payload['facultyReport']['members'] as $i => $m) {
                $out .= '<tr><td>' . $num($i + 1) . '</td><td>' . $safe($m->full_name) . '</td><td>' . $safe($m->university_name) . '</td><td>' . $safe($m->faculty ?: '—') . '</td><td>' . $safe($m->department ?: '—') . '</td><td>' . $safe($m->academic_rank ?: '—') . '</td><td>' . $safe($m->exact_specialization ?: $m->specialization ?: '—') . '</td><td>' . $num($m->active_assignments) . '</td><td>' . $num($m->evaluated_count) . '</td><td>' . $num($m->positive_count) . '</td><td>' . $num($m->negative_count) . '</td><td>' . $num($m->pending_count) . '</td><td>' . $num($m->apologized_count) . '</td><td>' . $num(number_format((float) $m->total_reward_syp)) . '</td></tr>';
            }
            $out .= '</tbody></table>';
        } elseif ($type === 'financial') {
            $out .= '<table border="1"><thead><tr><th>#</th><th>المقيم</th><th>الجامعة</th><th>الشهر</th><th>المرشح</th><th>حساب شام كاش</th><th>المبلغ (ل.س)</th><th>الحالة</th></tr></thead><tbody>';
            foreach ($payload['financialReport']['items'] as $i => $it) {
                $out .= '<tr><td>' . $num($i + 1) . '</td><td>' . $safe($it->facultyMember?->full_name ?? $it->evaluator_name_snapshot) . '</td><td>' . $safe($it->facultyMember?->university_name ?? '—') . '</td><td>' . $num($it->reward_month ?? '—') . '</td><td>' . $safe($it->committee?->application?->candidate?->full_name ?? '—') . '</td><td style="mso-number-format:\'\\@\';">' . $safe($it->facultyMember?->sham_cash_account ?: 'غير مسجل') . '</td><td>' . $num(number_format((float) $it->reward_amount)) . '</td><td>' . ($it->payout_status === 'paid' ? 'تم الصرف' : 'قيد الصرف') . '</td></tr>';
            }
            $out .= '</tbody></table>';
        } else {
            $out .= '<table border="1"><thead><tr><th>#</th><th>الجامعة</th><th>القطاع</th><th>الإجمالي</th><th>دكتوراه داخلية</th><th>دكتوراه خارجية</th><th>ماجستير داخلي نظري</th><th>ماجستير داخلي تطبيقي</th><th>ماجستير خارجي تطبيقي</th><th>سماح تدريس</th><th>تم الصدور</th><th>مرفوض</th><th>قيد الدراسة</th></tr></thead><tbody>';
            foreach ($payload['universityMatrix']['rows'] as $i => $r) {
                $out .= '<tr><td>' . $num($i + 1) . '</td><td>' . $safe($r['university_name']) . '</td><td>' . $safe($r['group_label']) . '</td><td>' . $num($r['total']) . '</td><td>' . $num($r['syrian_phd']) . '</td><td>' . $num($r['foreign_phd']) . '</td><td>' . $num($r['syrian_master_theo']) . '</td><td>' . $num($r['syrian_master_app']) . '</td><td>' . $num($r['foreign_master_app']) . '</td><td>' . $num($r['faculty_perm']) . '</td><td>' . $num($r['issued']) . '</td><td>' . $num($r['rejected']) . '</td><td>' . $num($r['in_progress']) . '</td></tr>';
            }
            $tot = $payload['universityMatrix']['totals'];
            $out .= '<tr style="font-weight:bold;background:#f7f3ea;"><td colspan="3">الإجمالي العام</td><td>' . $num($tot['total']) . '</td><td>' . $num($tot['syrian_phd']) . '</td><td>' . $num($tot['foreign_phd']) . '</td><td>' . $num($tot['syrian_master_theo']) . '</td><td>' . $num($tot['syrian_master_app']) . '</td><td>' . $num($tot['foreign_master_app']) . '</td><td>' . $num($tot['faculty_perm']) . '</td><td>' . $num($tot['issued']) . '</td><td>' . $num($tot['rejected']) . '</td><td>' . $num($tot['in_progress']) . '</td></tr>';
            $out .= '</tbody></table>';
        }

        $out .= '</body></html>';
        return $out;
    }
}
