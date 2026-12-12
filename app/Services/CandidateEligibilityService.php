<?php

namespace App\Services;

use App\Models\Application;
use App\Models\EquivalenceProfile;
use App\Models\ServiceType;
use Illuminate\Http\Request;

/**
 * الخدمة المركزية لفحص أهلية المرشحين وتحديد المسار المسموح:
 * (1) طلب جديد — (2) معاملة ترقية — (3) نقل مرشح — أو المنع مع توضيح السبب.
 */
class CandidateEligibilityService
{
    public const SYRIA_COUNTRY_ID = 1;
    public const SESSION_KEY = 'mohe_uni_eligibility_screening';
    public const SESSION_TTL_SECONDS = 7200; // ساعتان

    // نتائج الفحص الست الموحّدة
    public const OUTCOME_NEW_ALLOWED         = 'new_allowed';
    public const OUTCOME_UPGRADE_ALLOWED     = 'upgrade_allowed';
    public const OUTCOME_BLOCKED_PHD         = 'blocked_phd_archived';
    public const OUTCOME_TRANSFER_REQUIRED   = 'transfer_required';
    public const OUTCOME_ACTIVE_OR_ABSENCE   = 'active_or_unclosed_absence';
    public const OUTCOME_PERMANENT_REJECTION = 'permanent_rejection';

    /**
     * الخدمات الخمس الأساسية المسموحة في مسار «الطلب الجديد» (دون الماجستير الخارجي النظري).
     */
    public const NEW_APPLICATION_CODES = [
        'master_internal_applied',
        'master_internal_theoretical',
        'master_external_applied',
        'phd_internal_theoretical',
        'phd_external_theoretical',
    ];

    /**
     * مصفوفة الترقية الحصرية لمرشحي الماجستير المؤرشفين لدى نفس الجامعة.
     */
    public const UPGRADE_MATRIX = [
        'master_internal_applied'     => ['master_internal_theoretical', 'phd_internal_theoretical', 'phd_external_theoretical'],
        'master_internal_theoretical' => ['phd_internal_theoretical', 'phd_external_theoretical'],
        'master_external_applied'     => ['master_external_theoretical', 'phd_internal_theoretical', 'phd_external_theoretical'],
        'master_external_theoretical' => ['phd_internal_theoretical', 'phd_external_theoretical'],
        'phd_internal_theoretical'    => [],
        'phd_external_theoretical'    => [],
        'permission_request'          => [],
    ];

    /**
     * دليل الخدمات الرسمي وربطه بأسماء الطلبات والمسارات والرسوم.
     */
    public const SERVICE_CATALOG = [
        'master_internal_applied' => [
            'code'             => 'master_internal_applied',
            'label'            => 'ماجستير داخلي — تطبيقي',
            'en_label'         => 'Syrian Master (Applied)',
            'request_type'     => 'ماجستير داخلي - تطبيقي',
            'route'            => 'university.apply.syrian_masters_applied',
            'icon'             => 'fa-graduation-cap',
            'fee_syp'          => 10000,
            'is_upgrade_only'  => false,
            'desc'             => 'تعادل ماجستير من جامعة سورية للتدريس العملي والمخابر (دون شرط خبرة سنتين).',
        ],
        'master_internal_theoretical' => [
            'code'             => 'master_internal_theoretical',
            'label'            => 'ماجستير داخلي — نظري',
            'en_label'         => 'Syrian Master (Theoretical)',
            'request_type'     => 'ماجستير داخلي - نظري',
            'route'            => 'university.apply.syrian_masters_theoretical',
            'icon'             => 'fa-book-open-reader',
            'fee_syp'          => 10000,
            'is_upgrade_only'  => false,
            'desc'             => 'تعادل ماجستير من جامعة سورية للتدريس النظري (يتطلب خبرة تدريسية سنتين فأكثر).',
        ],
        'master_external_applied' => [
            'code'             => 'master_external_applied',
            'label'            => 'ماجستير خارجي — تطبيقي',
            'en_label'         => 'Foreign Master (Applied)',
            'request_type'     => 'ماجستير خارجي - تطبيقي',
            'route'            => 'university.apply.foreign_masters_applied',
            'icon'             => 'fa-earth-americas',
            'fee_syp'          => 10000,
            'is_upgrade_only'  => false,
            'desc'             => 'تعادل ماجستير غير سوري للتدريس العملي والمخابر (المسار الوحيد المتاح كطلب جديد للماجستير الخارجي).',
        ],
        'master_external_theoretical' => [
            'code'             => 'master_external_theoretical',
            'label'            => 'ماجستير خارجي — نظري',
            'en_label'         => 'Foreign Master (Theoretical — Upgrade Only)',
            'request_type'     => 'ماجستير خارجي - نظري',
            'route'            => null,
            'icon'             => 'fa-book-bookmark',
            'fee_syp'          => 10000,
            'is_upgrade_only'  => true,
            'desc'             => 'متاح حصراً كمعاملة ترقية لحملة الماجستير الخارجي التطبيقي بعد استكمال خبرة تدريسية سنتين داخل سوريا.',
        ],
        'phd_internal_theoretical' => [
            'code'             => 'phd_internal_theoretical',
            'label'            => 'دكتوراه سورية (داخلية)',
            'en_label'         => 'Syrian Doctorate',
            'request_type'     => 'دكتورة داخلي',
            'route'            => 'university.apply.syrian_doctorate',
            'icon'             => 'fa-user-graduate',
            'fee_syp'          => 20000,
            'is_upgrade_only'  => false,
            'desc'             => 'تعادل وتقييم درجة الدكتوراه من إحدى الجامعات الحكومية السورية (إنتاج علمي + مقابلة أهلية).',
        ],
        'phd_external_theoretical' => [
            'code'             => 'phd_external_theoretical',
            'label'            => 'دكتوراه غير سورية (خارجية)',
            'en_label'         => 'Foreign Doctorate',
            'request_type'     => 'دكتورة خارجية',
            'route'            => 'university.apply.foreign_doctorate',
            'icon'             => 'fa-award',
            'fee_syp'          => 20000,
            'is_upgrade_only'  => false,
            'desc'             => 'تعادل وتقييم درجة الدكتوراه الصادرة عن جامعة خارجية (إقامة + إنتاج علمي + مقابلة أهلية).',
        ],
        'permission_request' => [
            'code'             => 'permission_request',
            'label'            => 'عضو هيئة تدريسية — سماح بالتدريس',
            'en_label'         => 'Faculty Teaching Permission',
            'request_type'     => 'عضو هيئة تدريسية - سماح',
            'route'            => 'university.apply.faculty_permission',
            'icon'             => 'fa-chalkboard-user',
            'fee_syp'          => 20000,
            'is_upgrade_only'  => false,
            'desc'             => 'خاص بأعضاء الهيئة التدريسية في الجامعات الحكومية السورية للسماح بالتدريس في الجامعات الخاصة.',
        ],
    ];

    public static function serviceInfo(string $code): array
    {
        return self::SERVICE_CATALOG[$code] ?? [
            'code'            => $code,
            'label'           => $code,
            'en_label'        => '',
            'request_type'    => $code,
            'route'           => null,
            'icon'            => 'fa-file-lines',
            'fee_syp'         => 0,
            'is_upgrade_only' => false,
            'desc'            => '',
        ];
    }

    public static function serviceLabel(string $code): string
    {
        return self::serviceInfo($code)['label'];
    }

    /**
     * التحقق من جدول service_types للتأكد إن كانت الخدمة حصرية للترقية فقط (is_upgrade_only).
     */
    public static function isUpgradeOnlyService(string $code): bool
    {
        if ($code === 'master_external_theoretical') {
            return true;
        }
        $dbFlag = ServiceType::where('code', $code)->value('is_upgrade_only');
        return (bool) $dbFlag;
    }

    /**
     * قائمة الخدمات المسموحة في مسار «الطلب الجديد» مع استبعاد أي خدمة is_upgrade_only من قاعدة البيانات.
     */
    public static function newApplicationServices(): array
    {
        $upgradeOnlyDb = ServiceType::where('is_upgrade_only', true)->pluck('code')->all();
        $list = [];
        foreach (self::NEW_APPLICATION_CODES as $code) {
            if (in_array($code, $upgradeOnlyDb, true)) {
                continue;
            }
            $list[$code] = self::serviceInfo($code);
        }
        return $list;
    }

    /**
     * تطبيع الرقم الوطني / رقم جواز السفر والتحقق الصارم من صحته حسب الجنسية.
     *
     * @return array{ok: bool, normalized: string, error: ?string}
     */
    public static function validateAndNormalizeIdentity(int $nationalityId, string $rawId): array
    {
        $latin = strtr(trim($rawId), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        // إزالة كافة الفراغات والشرطات تلقائياً قبل الفحص والحفظ
        $cleaned = strtoupper((string) preg_replace('/[\s\-_]+/u', '', $latin));

        if ($nationalityId === self::SYRIA_COUNTRY_ID) {
            if (!preg_match('/^\d{11}$/', $cleaned)) {
                return [
                    'ok'         => false,
                    'normalized' => $cleaned,
                    'error'      => 'للجنسية السورية، يجب إدخال الرقم الوطني المكوّن من 11 رقماً بالضبط دون أحرف أو مسافات.',
                ];
            }
            return ['ok' => true, 'normalized' => $cleaned, 'error' => null];
        }

        if (!preg_match('/^[A-Z0-9]{5,20}$/', $cleaned)) {
            return [
                'ok'         => false,
                'normalized' => $cleaned,
                'error'      => 'لغير السوريين، يجب إدخال رقم جواز السفر (أحرف إنجليزية وأرقام بين 5 و 20 خانة بدون مسافات).',
            ];
        }

        return ['ok' => true, 'normalized' => $cleaned, 'error' => null];
    }

    /**
     * تطبيع النص العربي لمقارنة الاسم الثلاثي.
     */
    public static function normalizeArabicName(string $name): string
    {
        $s = mb_strtolower(trim($name), 'UTF-8');
        // إزالة التشكيل والتطويل
        $s = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s);
        $s = strtr($s, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي',
        ]);
        $s = (string) preg_replace('/\s+/u', ' ', $s);
        return trim($s);
    }

    /**
     * التحقق من وجود اختلاف واضح بين الاسم الثلاثي المُدخل والاسم المؤرشف.
     */
    public static function detectNameMismatch(string $enteredName, string $archivedName): ?string
    {
        $a = self::normalizeArabicName($enteredName);
        $b = self::normalizeArabicName($archivedName);
        if ($a === '' || $b === '' || $a === $b) {
            return null;
        }

        // إزالة "عبد " الملتصقة أو المفصولة لمقارنة أذكى
        $aCompact = str_replace('عبد ', 'عبد', $a);
        $bCompact = str_replace('عبد ', 'عبد', $b);
        if ($aCompact === $bCompact) {
            return null;
        }

        $wordsA = array_values(array_filter(explode(' ', $aCompact)));
        $wordsB = array_values(array_filter(explode(' ', $bCompact)));
        $common = array_intersect($wordsA, $wordsB);

        similar_text($aCompact, $bCompact, $pct);
        $overlapRatio = max(count($wordsA), count($wordsB)) > 0
            ? (count($common) / max(count($wordsA), count($wordsB)))
            : 0.0;

        if ($pct < 74.0 && $overlapRatio < 0.65) {
            return "تنبيه: هذا الرقم مسجّل في الأرشيف باسم ({$archivedName})، يرجى التأكد من صحة الرقم قبل المتابعة.";
        }

        return null;
    }

    /**
     * البحث عن ملف المرشح بالرقم الوطني أو جواز السفر (مع مراعاة تطبيع الفراغات والشرطات).
     */
    public static function findCandidateByNormalizedId(string $normalizedId): ?EquivalenceProfile
    {
        $direct = EquivalenceProfile::where('national_id', $normalizedId)->first();
        if ($direct) {
            return $direct;
        }

        return EquivalenceProfile::whereRaw(
            "UPPER(REPLACE(REPLACE(REPLACE(TRIM(national_id), ' ', ''), '-', ''), '_', '')) = ?",
            [strtoupper($normalizedId)]
        )->first();
    }

    /**
     * تحديد ما إذا كان الرفض ناتجاً عن عدم حضور 3 مقابلات (يسمح بالإلغاء وإعادة التقديم).
     */
    public static function isThreeAbsenceRejection(Application $app): bool
    {
        if ($app->status !== 'مرفوض') {
            return false;
        }
        $reason = (string) ($app->rejection_reason ?? '');
        return (int) ($app->interview_absences_count ?? 0) >= Application::MAX_INTERVIEW_ATTEMPTS
            || ($app->interview_last_result === 'absent_3')
            || str_contains($reason, 'تغيب')
            || str_contains($reason, 'غياب')
            || str_contains($reason, 'عدم حضور');
    }

    /**
     * تحديد ما إذا كان الرفض نهائياً دائماً (إنتاج علمي مع تظلم، لجنة عامة، رسوب مقابلة، أو قرار رفض نهائي).
     */
    public static function isPermanentRejection(Application $app): bool
    {
        if ($app->status !== 'مرفوض') {
            return false;
        }
        // رفض معاملة نقل مرشح هو إجراء إداري فقط ولا يُعدّ رفضاً أكاديمياً نهائياً ولا يحظر المرشح
        if ($app->isTransfer()) {
            return false;
        }
        if (self::isThreeAbsenceRejection($app)) {
            return false;
        }

        $reason = (string) ($app->rejection_reason ?? '');
        $track = (string) ($app->committee_track ?? '');

        if (
            $app->scientific_production_substatus === 'final_rejected'
            || ($app->scientific_production_approved !== null && (int) $app->scientific_production_approved === 0)
            || $track === 'scientific_production'
            || $track === 'general_committee'
            || $app->interview_last_result === 'failed'
            || str_contains($reason, 'الإنتاج العلمي')
            || str_contains($reason, 'تظلم')
            || str_contains($reason, 'اللجنة العامة')
            || ($app->decisions && $app->decisions->isNotEmpty())
        ) {
            return true;
        }

        // أي رفض غير مرتبط بغياب 3 مقابلات يُعامل كرفض نهائي حرصاً على الالتزام بقرارات المجلس
        return true;
    }

    /**
     * الفحص الذكي الكامل لأهلية المرشح وتحديد الحالة (1..6) والمسارات المسموحة بدقة.
     */
    public function evaluate(int $nationalityId, string $rawIdNumber, string $fullName, int $currentUniversityId): array
    {
        $idCheck = self::validateAndNormalizeIdentity($nationalityId, $rawIdNumber);
        if (!$idCheck['ok']) {
            return [
                'valid' => false,
                'error' => $idCheck['error'],
            ];
        }

        $normalizedId = $idCheck['normalized'];
        $cleanFullName = trim((string) preg_replace('/\s+/u', ' ', $fullName));
        if (mb_strlen($cleanFullName, 'UTF-8') < 4) {
            return [
                'valid' => false,
                'error' => 'يرجى إدخال الاسم الثلاثي الكامل للمرشح.',
            ];
        }

        $candidate = self::findCandidateByNormalizedId($normalizedId);
        $nameWarning = $candidate
            ? self::detectNameMismatch($cleanFullName, (string) $candidate->full_name)
            : null;

        $basePayload = [
            'valid'                     => true,
            'nationality_id'            => $nationalityId,
            'national_id'               => $normalizedId,
            'entered_name'              => $cleanFullName,
            'candidate'                 => $candidate,
            'candidate_id'              => $candidate?->id,
            'archived_name'             => $candidate?->full_name,
            'name_warning'              => $nameWarning,
            'university_id'             => $currentUniversityId,
            'allowed_codes'             => [],
            'allowed_services'          => [],
            'can_upgrade_with_transfer' => false,
            'rejected_upgrade_codes'    => [],
            'rejected_upgrade_labels'   => [],
            'all_upgrades_rejected'     => false,
            'blocking_app'              => null,
            'archived_app'              => null,
            'archived_code'             => null,
            'archived_label'            => null,
            'previous_decision'         => null,
            'can_cancel_blocking'       => false,
            'checked_at'                => now()->timestamp,
        ];

        if (!$candidate) {
            $newServices = self::newApplicationServices();
            return array_merge($basePayload, [
                'outcome'          => self::OUTCOME_NEW_ALLOWED,
                'allowed_codes'    => array_merge(array_keys($newServices), ['permission_request']),
                'allowed_services' => $newServices,
            ]);
        }

        // جلب كافة معاملات المرشح غير المسودة وغير الملغاة
        $allApps = Application::with([
                'workUniversity',
                'latestDecision',
                'decisions',
                'serviceType',
                'scientificProductionCommittees',
                'educations.level',
            ])
            ->where('candidate_id', $candidate->id)
            ->latest('id')
            ->get();

        $relevantApps = $allApps->filter(function (Application $a) {
            return $a->status !== 'مسودة' && !$a->isCancelled();
        })->values();

        // الحالة 5: طلب قيد الإجراء أو رفض عدم حضور 3 مقابلات لم يُلغَ بعد (يمنع فتح طلب متزامن)
        $activeOrUnclosedAbsence = $relevantApps->first(function (Application $a) {
            $st = (string) $a->status;
            if (self::isThreeAbsenceRejection($a)) {
                return true;
            }
            return !in_array($st, ['تم الصدور', 'مرفوض', 'مسودة', 'ملغى'], true);
        });

        if ($activeOrUnclosedAbsence) {
            $belongsToCurrentUni = (int) $activeOrUnclosedAbsence->work_university_id === $currentUniversityId;
            return array_merge($basePayload, [
                'outcome'              => self::OUTCOME_ACTIVE_OR_ABSENCE,
                'blocking_app'         => $activeOrUnclosedAbsence,
                'is_absence_reject'    => self::isThreeAbsenceRejection($activeOrUnclosedAbsence),
                'belongs_to_this_uni'  => $belongsToCurrentUni,
                'can_cancel_blocking'  => $belongsToCurrentUni && $activeOrUnclosedAbsence->canBeDeletedByUniversity(),
            ]);
        }

        // التحقق من وجود قرار تعادل معتمد ومؤرشف سابق (تم الصدور أو قرار معتمد غير مرفوض)
        $latestApproved = $relevantApps->first(function (Application $a) {
            return $a->status === 'تم الصدور'
                || ($a->status !== 'مرفوض' && $a->decisions && $a->decisions->isNotEmpty());
        });

        // في حال عدم وجود قرار تعادل سابق معتمد: أي رفض نهائي على طلب جديد يمنع التقديم نهائياً (الحالة 6)
        if (!$latestApproved) {
            $permRejectedNew = $relevantApps->first(
                fn (Application $a) => !$a->isTransfer() && self::isPermanentRejection($a)
            );
            if ($permRejectedNew) {
                return array_merge($basePayload, [
                    'outcome'      => self::OUTCOME_PERMANENT_REJECTION,
                    'blocking_app' => $permRejectedNew,
                ]);
            }
        }

        if ($latestApproved) {
            $archivedCode = $latestApproved->serviceCode();
            $archivedLabel = self::serviceLabel($archivedCode);
            $archivedUniId = (int) $latestApproved->work_university_id;
            $prevDecision = $latestApproved->latestDecision ?? $latestApproved->decisions->first();

            // عند رفض معاملة ترقية أو نقل سابقة، لا يُحظر المرشح ولا يُمنع من إعادة الترقية؛ يبقى على درجته المعتمدة وتبقى كافة مسارات مصفوفة الترقية متاحة
            $allowedUpgradeCodes = self::UPGRADE_MATRIX[$archivedCode] ?? [];

            $upgradeServices = [];
            foreach ($allowedUpgradeCodes as $uCode) {
                $upgradeServices[$uCode] = self::serviceInfo($uCode);
            }

            // الحالة 4: مرشح مؤرشف لدى جامعة أخرى -> يظهر (1) نقل بنفس الحالة + (2) ترقية مع نقل تلقائي (إن توفرت ترقيات مسموحة)
            if ($archivedUniId > 0 && $archivedUniId !== $currentUniversityId) {
                return array_merge($basePayload, [
                    'outcome'                   => self::OUTCOME_TRANSFER_REQUIRED,
                    'archived_app'              => $latestApproved,
                    'archived_code'             => $archivedCode,
                    'archived_label'            => $archivedLabel,
                    'previous_decision'         => $prevDecision,
                    'allowed_codes'             => $allowedUpgradeCodes,
                    'allowed_services'          => $upgradeServices,
                    'can_upgrade_with_transfer' => !empty($allowedUpgradeCodes),
                ]);
            }

            // الحالة 3: مرشح دكتوراه مؤرشف لدى نفس الجامعة -> ممنوع الترقية أو التقديم مجدداً
            if (empty($allowedUpgradeCodes)) {
                return array_merge($basePayload, [
                    'outcome'           => self::OUTCOME_BLOCKED_PHD,
                    'archived_app'      => $latestApproved,
                    'archived_code'     => $archivedCode,
                    'archived_label'    => $archivedLabel,
                    'previous_decision' => $prevDecision,
                ]);
            }

            // الحالة 2: مرشح ماجستير مؤرشف لدى نفس الجامعة -> معاملات الترقية فقط (دون نقل لأن المرشح في نفس الجامعة)
            return array_merge($basePayload, [
                'outcome'           => self::OUTCOME_UPGRADE_ALLOWED,
                'archived_app'      => $latestApproved,
                'archived_code'     => $archivedCode,
                'archived_label'    => $archivedLabel,
                'previous_decision' => $prevDecision,
                'allowed_codes'     => $allowedUpgradeCodes,
                'allowed_services'  => $upgradeServices,
            ]);
        }

        // الحالة 1: مرشح مؤهل لطلب جديد (لم يسبق له تقديم أو أُلغي طلبه السابق بعد 3 غيابات)
        $cancelledAbsence = $allApps->first(fn (Application $a) => $a->isCancelled());
        $newServices = self::newApplicationServices();

        return array_merge($basePayload, [
            'outcome'              => self::OUTCOME_NEW_ALLOWED,
            'allowed_codes'        => array_merge(array_keys($newServices), ['permission_request']),
            'allowed_services'     => $newServices,
            'had_cancelled_record' => (bool) $cancelledAbsence,
        ]);
    }

    /**
     * حفظ نتيجة الفحص الموثّقة في جلسة المستخدم لمنع تجاوز البوابة أو التلاعب بالرقم.
     */
    public function storeScreeningSession(Request $request, array $result): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'nationality_id' => $result['nationality_id'],
            'national_id'    => $result['national_id'],
            'full_name'      => $result['entered_name'],
            'archived_name'  => $result['archived_name'],
            'outcome'        => $result['outcome'],
            'candidate_id'   => $result['candidate_id'],
            'archived_app_id'=> $result['archived_app']?->id,
            'archived_code'  => $result['archived_code'],
            'allowed_codes'  => $result['allowed_codes'] ?? [],
            'university_id'  => $result['university_id'],
            'checked_at'     => now()->timestamp,
        ]);
    }

    public function getValidScreeningSession(Request $request, int $universityId): ?array
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (!is_array($data)) {
            return null;
        }
        if ((int) ($data['university_id'] ?? 0) !== $universityId) {
            return null;
        }
        if ((now()->timestamp - (int) ($data['checked_at'] ?? 0)) > self::SESSION_TTL_SECONDS) {
            $request->session()->forget(self::SESSION_KEY);
            return null;
        }
        return $data;
    }

    /**
     * حارس خادمي صارم (Server-Side Guard) قبل فتح أو إرسال أي نموذج «طلب جديد».
     *
     * @return array{ok: bool, error: ?string, session: ?array}
     */
    public function verifyNewApplicationAccess(Request $request, string $serviceCode, int $universityId, bool $isDraftEdit = false): array
    {
        if (self::isUpgradeOnlyService($serviceCode)) {
            return [
                'ok'      => false,
                'error'   => 'معاملة الماجستير الخارجي النظري ممنوعة كطلب جديد وتُتاح حصراً كمعاملة ترقية لحاملي الماجستير الخارجي التطبيقي.',
                'session' => null,
            ];
        }

        // في حال تعديل مسودة قائمة أو استكمال وثائق لطلب يتبع نفس الجامعة نسمح بالوصول دون إعادة الفحص الأولي
        if ($isDraftEdit) {
            return ['ok' => true, 'error' => null, 'session' => $this->getValidScreeningSession($request, $universityId)];
        }

        $sess = $this->getValidScreeningSession($request, $universityId);
        if (!$sess) {
            return [
                'ok'      => false,
                'error'   => 'يرجى فحص حالة المرشح عبر «بوابة الفحص والتوجيه الذكي» أولاً قبل فتح نموذج التقديم.',
                'session' => null,
            ];
        }

        if (($sess['outcome'] ?? '') !== self::OUTCOME_NEW_ALLOWED) {
            return [
                'ok'      => false,
                'error'   => 'نتيجة الفحص لا تسمح بفتح طلب جديد لهذا المرشح؛ يرجى اتباع المسار المحدّد في بوابة الفحص.',
                'session' => $sess,
            ];
        }

        if (!in_array($serviceCode, $sess['allowed_codes'] ?? [], true)) {
            return [
                'ok'      => false,
                'error'   => 'هذا النوع من المعاملات غير متاح ضمن مسار الطلب الجديد.',
                'session' => $sess,
            ];
        }

        // إعادة فحص حية من قاعدة البيانات لمنع أي تلاعب أو تغيّر في حالة المرشح أثناء الجلسة
        $live = $this->evaluate(
            (int) $sess['nationality_id'],
            (string) $sess['national_id'],
            (string) $sess['full_name'],
            $universityId
        );

        if (empty($live['valid']) || ($live['outcome'] ?? '') !== self::OUTCOME_NEW_ALLOWED) {
            return [
                'ok'      => false,
                'error'   => $live['error'] ?? 'تغيّرت حالة المرشح ولم يعد مؤهلاً لفتح طلب جديد؛ يرجى إعادة الفحص عبر بوابة الفحص.',
                'session' => $sess,
            ];
        }

        return ['ok' => true, 'error' => null, 'session' => $sess];
    }

    /**
     * حارس خادمي صارم (Server-Side Guard) لمسار «معاملة الترقية» (نفس الجامعة أو ترقية مع نقل تلقائي من جامعة أخرى).
     */
    public function verifyUpgradeAccess(Request $request, EquivalenceProfile $candidate, string $targetCode, int $universityId): array
    {
        $sess = $this->getValidScreeningSession($request, $universityId);
        if (!$sess || (int) ($sess['candidate_id'] ?? 0) !== (int) $candidate->id) {
            return [
                'ok'    => false,
                'error' => 'يرجى فحص المرشح عبر بوابة الفحص والتوجيه الذكي أولاً قبل بدء معاملة الترقية.',
            ];
        }

        $live = $this->evaluate(
            (int) ($candidate->nationality_id ?: self::SYRIA_COUNTRY_ID),
            (string) $candidate->national_id,
            (string) $candidate->full_name,
            $universityId
        );

        $isSameUniUpgrade = ($live['outcome'] ?? '') === self::OUTCOME_UPGRADE_ALLOWED;
        $isCrossUniUpgrade = ($live['outcome'] ?? '') === self::OUTCOME_TRANSFER_REQUIRED
            && !empty($live['can_upgrade_with_transfer']);

        if (empty($live['valid']) || (!$isSameUniUpgrade && !$isCrossUniUpgrade)) {
            return [
                'ok'    => false,
                'error' => 'هذا المرشح غير مؤهل لمعاملة الترقية حالياً وفق قواعد الأرشيف.',
            ];
        }

        if (!in_array($targetCode, $live['allowed_codes'] ?? [], true)) {
            $wasRejected = in_array($targetCode, $live['rejected_upgrade_codes'] ?? [], true);
            return [
                'ok'    => false,
                'error' => $wasRejected
                    ? 'لا يمكن تقديم طلب ترقية لهذه الدرجة لوجود قرار عدم موافقة سابق عليها، بينما يبقى المرشح معتمداً على درجته المؤرشفة السابقة.'
                    : 'الترقية المطلوبة غير مسموحة لهذه الدرجة وفق مصفوفة الترقية المعتمدة.',
            ];
        }

        /** @var Application $archivedApp */
        $archivedApp = $live['archived_app'];

        return [
            'ok'                 => true,
            'error'              => null,
            'evaluation'         => $live,
            'archived_app'       => $archivedApp,
            'is_cross_university'=> ((int) $archivedApp->work_university_id !== $universityId),
        ];
    }

    /**
     * حارس خادمي صارم (Server-Side Guard) لمسار «معاملة نقل مرشح» (GET و POST).
     */
    public function verifyTransferAccess(Request $request, EquivalenceProfile $candidate, int $universityId): array
    {
        $sess = $this->getValidScreeningSession($request, $universityId);
        if (!$sess || (int) ($sess['candidate_id'] ?? 0) !== (int) $candidate->id) {
            return [
                'ok'    => false,
                'error' => 'يرجى فحص المرشح عبر بوابة الفحص والتوجيه الذكي أولاً قبل تقديم معاملة النقل.',
            ];
        }

        $live = $this->evaluate(
            (int) ($candidate->nationality_id ?: self::SYRIA_COUNTRY_ID),
            (string) $candidate->national_id,
            (string) $candidate->full_name,
            $universityId
        );

        if (empty($live['valid']) || ($live['outcome'] ?? '') !== self::OUTCOME_TRANSFER_REQUIRED) {
            return [
                'ok'    => false,
                'error' => 'هذا المرشح غير مؤهل لمعاملة النقل حالياً.',
            ];
        }

        return [
            'ok'           => true,
            'error'        => null,
            'evaluation'   => $live,
            'archived_app' => $live['archived_app'],
        ];
    }
}
