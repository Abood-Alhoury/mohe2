<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Builders\ApplicationBuilder;

class Application extends Model
{
    public const MAX_INTERVIEW_ATTEMPTS = 3;

    protected $table = 'applications';

    protected $fillable = [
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
        'new_uni_request_no',
        'new_uni_request_date',
        'is_first_time',
        'study_system',
        'has_previous_degree',
        'is_residence_exempt',
        'status',
        'interview_date',
        'interview_time',
        'interview_notes',
        'interview_absences_count',
        'interview_absence_history',
        'interview_last_result',
        'eligibility_decision_no',
        'eligibility_decision_date',
        'user_id',
        'committee_track',
        'experience_approved',
        'scientific_production_approved',
        'scientific_production_date',
        'scientific_production_decision_no',
        'scientific_production_notes',
        'scientific_production_substatus',
        'rejection_reason',
        'cancelled_at',
        'cancellation_reason',
        'custom_fields_data',
    ];

    protected $casts = [
        'is_residence_exempt'       => 'boolean',
        'interview_absences_count'  => 'integer',
        'interview_absence_history' => 'array',
        'custom_fields_data'        => 'array',
        'cancelled_at'              => 'datetime',
    ];

    public const ADMIN_SIDEBAR_BADGES_CACHE_KEY = 'mohe_admin_sidebar_badges_v1';

    protected static function booted(): void
    {
        static::saved(fn () => static::flushAdminSidebarBadgesCache());
        static::deleted(fn () => static::flushAdminSidebarBadgesCache());
    }

    public static function flushAdminSidebarBadgesCache(): void
    {
        try {
            \Illuminate\Support\Facades\Cache::forget(self::ADMIN_SIDEBAR_BADGES_CACHE_KEY);
            \Illuminate\Support\Facades\Cache::forget(self::ADMIN_SIDEBAR_BADGES_CACHE_KEY . '_sp');
        } catch (\Throwable $e) {
            // تجاهل عند غياب الكاش
        }
    }

    public function newEloquentBuilder($query)
    {
        return new ApplicationBuilder($query);
    }

    public function getStatusAttribute($value)
    {
        if (is_numeric($value)) {
            return ApplicationStatus::nameById((int) $value) ?? $value;
        }
        return $value;
    }

    public function setStatusAttribute($value)
    {
        if (is_string($value) && !is_numeric($value)) {
            if ($value === 'إنتاج علمي' || $value === 'بانتظار لجنة الإنتاج العلمي') {
                $id = ApplicationStatus::idByName('بانتظار لجنة إنتاج علمي') ?? 5;
            } else {
                $id = ApplicationStatus::idByName($value);
            }
            $this->attributes['status'] = $id ?? 2;
        } else {
            $this->attributes['status'] = $value ?? 2;
        }
    }

    public function getRequestTypeAttribute($value)
    {
        if (is_numeric($value)) {
            return ApplicationRequestType::nameById((int) $value) ?? $value;
        }
        return $value;
    }

    public function setRequestTypeAttribute($value)
    {
        if (is_string($value) && !is_numeric($value)) {
            $id = ApplicationRequestType::idByName($value);
            $this->attributes['request_type'] = $id ?? 1;
        } else {
            $this->attributes['request_type'] = $value;
        }
    }

    public function getStatusIdAttribute()
    {
        return $this->attributes['status'] ?? null;
    }

    public function getRequestTypeIdAttribute()
    {
        return $this->attributes['request_type'] ?? null;
    }

    public function requestTypeRelation()
    {
        return $this->belongsTo(ApplicationRequestType::class, 'request_type');
    }

    public function requestType()
    {
        return $this->belongsTo(ApplicationRequestType::class, 'request_type');
    }

    /**
     * التحقق مما إذا كانت المعاملة تتطلب مقابلة وقرار أهلية تدريسية
     */
    public function requiresEligibility(): bool
    {
        $typeName = (string) ($this->request_type ?? $this->requestType?->name ?? '');

        if (
            str_contains($typeName, 'تطبيقي') ||
            str_contains($typeName, 'سماح') ||
            str_contains($typeName, 'هيئة تدريسية')
        ) {
            return false;
        }

        if (str_contains($typeName, 'نظري') || str_contains($typeName, 'دكتوراه') || str_contains($typeName, 'دكتورة')) {
            return true;
        }

        if (str_contains($typeName, 'ماجستير') && (str_contains($typeName, 'خارجي') || str_contains($typeName, 'غير سوري'))) {
            return false;
        }

        $rawId = (int) ($this->attributes['request_type'] ?? 0);
        return in_array($rawId, [2, 3, 6, 7], true);
    }

    public function serviceType()
    {
        return $this->belongsTo(ServiceType::class, 'service_type_id');
    }

    public function isCancelled(): bool
    {
        return $this->status === 'ملغى' || $this->cancelled_at !== null;
    }

    /**
     * التحقق مما إذا كان الطلب قد أُرشف رسمياً في سجل الأرشيف لدى الجامعة
     * (إما بصدور القرار النهائي «تم الصدور / موافقة» أو بإصدار ورفع قرار رسمي أو كتاب عدم موافقة في application_decisions).
     */
    public function isInUniversityArchive(): bool
    {
        $rawStatus = $this->getRawOriginal('status');
        $statusName = trim((string) $this->status);

        if (
            (is_numeric($rawStatus) && (int) $rawStatus === 8)
            || in_array($statusName, ['تم الصدور', 'موافقة'], true)
        ) {
            return true;
        }

        return $this->relationLoaded('decisions')
            ? $this->decisions->isNotEmpty()
            : $this->decisions()->exists();
    }

    /**
     * التحقق مما إذا كان يحق للجامعة حذف هذا الطلب نهائياً من بوابتها.
     * القاعدة المعتمدة: يُسمح للجامعة بحذف الطلب نهائياً في أي مرحلة قبل الأرشفة،
     * ومتى ما تأرشف الطلب في أرشيف الجامعة لا يمكن حذفه من عندها إطلاقاً.
     */
    public function canBeDeletedByUniversity(): bool
    {
        return !$this->isInUniversityArchive();
    }

    public function isUpgrade(): bool
    {
        return ($this->application_purpose ?? 'new') === 'upgrade';
    }

    public function isTransfer(): bool
    {
        return ($this->application_purpose ?? 'new') === 'transfer';
    }

    /**
     * التحقق مما إذا كانت المعاملة «ترقية مع نقل تلقائي» من جامعة أخرى.
     */
    public function isUpgradeWithTransfer(): bool
    {
        if (!$this->isUpgrade() || !$this->parent_application_id) {
            return false;
        }

        $parentUniId = $this->relationLoaded('parentApplication')
            ? (int) ($this->parentApplication?->work_university_id ?? 0)
            : (int) (self::where('id', $this->parent_application_id)->value('work_university_id') ?? 0);

        return $parentUniId > 0 && $parentUniId !== (int) $this->work_university_id;
    }

    public function purposeLabel(): string
    {
        if ($this->isUpgradeWithTransfer()) {
            return 'ترقية ونقل';
        }

        return match ($this->application_purpose ?? 'new') {
            'upgrade'  => 'ترقية',
            'transfer' => 'نقل مرشح',
            default    => 'طلب جديد',
        };
    }

    public function childApplications()
    {
        return $this->hasMany(self::class, 'parent_application_id');
    }

    /**
     * استبعاد السجلات المؤرشفة القديمة للمرشحين الذين نُقلوا لاحقاً (بنقل أو بترقية+نقل معتمدة) إلى جامعة أخرى،
     * بحيث يظهر المرشح فقط في أرشيف جامعته الجديدة دون بقاء سجله في أرشيف الجامعة السابقة.
     */
    public function scopeExcludeTransferredOut($query)
    {
        $issuedId = ApplicationStatus::idByName('تم الصدور') ?? 8;
        $rejectedId = ApplicationStatus::idByName('مرفوض') ?? 9;

        return $query->where(function ($outer) use ($issuedId, $rejectedId) {
            // لا نُخفي قرارات الرفض المستقلة؛ نُخفي فقط السجل المعتمد السابق إذا صدر للمرشح قرار أحدث في جامعة أخرى
            $outer->whereIn('applications.status', [$rejectedId, 'مرفوض', 9, '9', 10, '10'])
                ->orWhereNotExists(function ($sub) use ($issuedId) {
                    $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('applications as newer_apps')
                        ->whereColumn('newer_apps.candidate_id', 'applications.candidate_id')
                        ->whereColumn('newer_apps.id', '>', 'applications.id')
                        ->whereColumn('newer_apps.work_university_id', '!=', 'applications.work_university_id')
                        ->whereNull('newer_apps.cancelled_at')
                        ->whereIn('newer_apps.status', [$issuedId, 'تم الصدور', 8, '8']);
                });
        });
    }

    /**
     * تحديد الرمز المعياري للخدمة (service_types.code) لهذا الطلب.
     */
    public function serviceCode(): string
    {
        if ($this->relationLoaded('serviceType') && $this->serviceType?->code) {
            return (string) $this->serviceType->code;
        }
        if (!empty($this->service_type_id)) {
            $code = ServiceType::where('id', $this->service_type_id)->value('code');
            if ($code) {
                return (string) $code;
            }
        }

        $typeName = (string) ($this->request_type ?? $this->requestType?->name ?? '');
        $rawId = (int) ($this->attributes['request_type'] ?? 0);

        if ($rawId === 4 || str_contains($typeName, 'سماح') || str_contains($typeName, 'هيئة تدريسية')) {
            return 'permission_request';
        }
        if (str_contains($typeName, 'دكتور')) {
            return (str_contains($typeName, 'خارج') || str_contains($typeName, 'غير سور') || $rawId === 7)
                ? 'phd_external_theoretical'
                : 'phd_internal_theoretical';
        }
        if (str_contains($typeName, 'خارج') || str_contains($typeName, 'غير سور') || $rawId === 5) {
            return str_contains($typeName, 'نظري')
                ? 'master_external_theoretical'
                : 'master_external_applied';
        }
        if (str_contains($typeName, 'نظري') || $rawId === 2) {
            return 'master_internal_theoretical';
        }

        return 'master_internal_applied';
    }

    public function previousServiceLabel(): ?string
    {
        if (empty($this->previous_service_code)) {
            return null;
        }
        return \App\Services\CandidateEligibilityService::serviceLabel((string) $this->previous_service_code);
    }

    /**
     * التحقق مما إذا كانت المعاملة تتطلب لجنة إنتاج علمي (الدكتوراه الداخلية والخارجية حصراً، دون الماجستير والسماح بالتدريس)
     */
    public function requiresScientificProduction(): bool
    {
        $typeName = (string) ($this->request_type ?? $this->requestType?->name ?? '');

        if (
            str_contains($typeName, 'ماجستير') ||
            str_contains($typeName, 'سماح') ||
            str_contains($typeName, 'هيئة تدريسية')
        ) {
            return false;
        }

        if (str_contains($typeName, 'دكتوراه') || str_contains($typeName, 'دكتورة')) {
            return true;
        }

        $rawId = (int) ($this->attributes['request_type'] ?? 0);
        return in_array($rawId, [3, 7], true);
    }

    /**
     * هل المعاملة دكتوراه سورية (داخلية)؟
     */
    public function isInternalDoctorate(): bool
    {
        if (!$this->requiresScientificProduction()) {
            return false;
        }
        $typeName = (string) ($this->request_type ?? $this->requestType?->name ?? '');
        $rawId = (int) ($this->attributes['request_type'] ?? 0);

        return $rawId === 3
            || str_contains($typeName, 'داخلي')
            || (str_contains($typeName, 'سوري') && !str_contains($typeName, 'غير سوري'));
    }

    /**
     * هل المعاملة دكتوراه غير سورية (خارجية)؟
     */
    public function isForeignDoctorate(): bool
    {
        if (!$this->requiresScientificProduction()) {
            return false;
        }
        $typeName = (string) ($this->request_type ?? $this->requestType?->name ?? '');
        $rawId = (int) ($this->attributes['request_type'] ?? 0);

        return $rawId === 7
            || str_contains($typeName, 'خارجي')
            || str_contains($typeName, 'غير سوري');
    }

    /**
     * نطاق استعلام موحد لمعاملات الدكتوراه الخاضعة للإنتاج العلمي (الداخلية والخارجية حصراً)
     */
    public function scopeDoctorateScientificProduction($query)
    {
        $doctorateTypeIds = ApplicationRequestType::cachedAll()
            ->filter(function ($type) {
                $name = (string) ($type->name ?? '');
                return str_contains($name, 'دكتور')
                    && !str_contains($name, 'سماح')
                    && !str_contains($name, 'هيئة تدريسية')
                    && !str_contains($name, 'ماجستير');
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $ids = array_values(array_unique(array_merge([3, 7], $doctorateTypeIds)));

        return $query->whereIn('request_type', $ids);
    }

    public function statusRelation()
    {
        return $this->belongsTo(ApplicationStatus::class, 'status');
    }

    public function parentApplication()
    {
        return $this->belongsTo(Application::class, 'parent_application_id');
    }

    public function transferChildren()
    {
        return $this->hasMany(Application::class, 'parent_application_id');
    }

    public function candidate()
    {
        return $this->belongsTo(EquivalenceProfile::class, 'candidate_id');
    }

    /**
     * Alias for candidate relationship for developer ergonomics
     */
    public function profile()
    {
        return $this->belongsTo(EquivalenceProfile::class, 'candidate_id');
    }

    /**
     * Check if application is finalized / archived
     */
    public function isArchived(): bool
    {
        $status = $this->attributes['status'] ?? $this->status;
        return in_array($status, [8, '8', 'تم الصدور', 9, '9', 'مرفوض', 10, '10']);
    }

    public function workUniversity()
    {
        return $this->belongsTo(LookupUniversity::class, 'work_university_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function courses()
    {
        return $this->hasMany(ApplicationCourse::class, 'application_id');
    }

    public function educations()
    {
        return $this->hasMany(Education::class, 'application_id');
    }

    public function experiences()
    {
        return $this->hasMany(ApplicationExperience::class, 'application_id');
    }

    /**
     * Total days of verified teaching experience
     */
    public function getTotalExperienceDaysAttribute(): int
    {
        return (int) $this->experiences->sum(function ($exp) {
            if ($exp->duration_days > 0) {
                return $exp->duration_days;
            }
            if ($exp->start_date && $exp->end_date) {
                $start = \Carbon\Carbon::parse($exp->start_date);
                $end = \Carbon\Carbon::parse($exp->end_date);
                return max(0, $start->diffInDays($end));
            }
            return 0;
        });
    }

    /**
     * Check if cumulative experience >= 2 years (730 days)
     */
    public function getHasTwoYearsExperienceAttribute(): bool
    {
        return $this->total_experience_days >= 730;
    }

    public function messages()
    {
        return $this->hasMany(ApplicationMessage::class, 'application_id')->orderBy('created_at', 'asc');
    }

    public function decisions()
    {
        return $this->hasMany(ApplicationDecision::class, 'application_id')->latest();
    }

    public function latestDecision()
    {
        return $this->hasOne(ApplicationDecision::class, 'application_id')->latestOfMany();
    }

    /**
     * Send automated notification message and trigger SMS notification to university on status changes.
     */
    public function notifyUniversityOfStatusChange($newStatus, $customNotes = null, $senderId = null)
    {
        $candidateName = $this->candidate ? $this->candidate->full_name : 'المرشح';
        $appNo = $this->application_no ?: $this->id;
        $senderId = $senderId ?: (\Illuminate\Support\Facades\Auth::id() ?? 1);

        $messages = [
            'تحت التدقيق الأولي' => "🔍 [تحديث حالة الطلب]: تم تغيير حالة المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (تحت التدقيق الأولي). يجري تدقيق ومراجعة البيانات والوثائق أصولاً.",
            'بانتظار لجنة إنتاج علمي' => "🔬 [تحديث حالة الطلب]: تم تحويل المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (بانتظار لجنة الإنتاج العلمي) لتقييم الأبحاث والنتاج العلمي.",
            'بانتظار لجنة الإنتاج العلمي' => "🔬 [تحديث حالة الطلب]: تم تحويل المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (بانتظار لجنة الإنتاج العلمي) لتقييم الأبحاث والنتاج العلمي.",
            'بانتظار المقابلة' => "👥 [تحديث حالة الطلب]: تم تحويل المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (بانتظار المقابلة). سيتم إشعاركم بموعد ومكان المقابلة فور تثبيتها.",
            'بانتظار الوثائق' => "⚠️ [إشعار رسمي - بانتظار الوثائق والتعديل]: تم تحويل حالة المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (بانتظار الوثائق). يرجى استكمال وتعديل الوثائق والمستندات المطلوبة عبر زر التعديل ثم إرسال الطلب مجدداً للوزارة.",
            'بانتظار إصدار القرار' => "📋 [تحديث حالة الطلب]: تم تحويل المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (بانتظار إصدار القرار) بعد استيفاء الشروط واجتياز المتطلبات بنجاح.",
            'بانتظار صدور القرار' => "📋 [تحديث حالة الطلب]: تم تحويل المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى (بانتظار إصدار القرار) بعد استيفاء الشروط واجتياز المتطلبات بنجاح.",
            'تم الصدور' => "📜 [إشعار رسمي - صدور قرار التعادل]: تم صدور قرار معادلة الشهادة العلمية رسمياً للطلب رقم (#{$appNo}) للمرشح ({$candidateName}). يمكنك الاطلاع على نسخة القرار وتحميلها أصولاً.",
            'مرفوض' => "❌ [تحديث حالة الطلب]: تم رفض طلب التعادل رقم (#{$appNo}) للمرشح ({$candidateName}).",
            'لجنة عامة' => "🏛️ [تحديث حالة الطلب]: تم إحالة المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى اللجنة العامة للنظر فيها.",
            'معلق' => "⏳ [تحديث حالة الطلب]: تم تعليق المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) ريثما يتم استكمال الإجراءات.",
        ];

        $msgText = $messages[$newStatus] ?? "🔔 [تحديث حالة الطلب]: تم تغيير حالة المعاملة رقم (#{$appNo}) للمرشح ({$candidateName}) إلى ({$newStatus}).";
        if ($customNotes) {
            $msgText .= " (ملاحظات: " . $customNotes . ")";
        }

        // 1. Create in-app ApplicationMessage for University
        ApplicationMessage::create([
            'application_id' => $this->id,
            'sender_id'      => $senderId,
            'message'        => $msgText,
            'is_read'        => false,
        ]);

        // 2. Dispatch / Log SMS Notification
        $uniName = $this->workUniversity->name ?? 'الجامعة الخاصة المعنية';
        \Illuminate\Support\Facades\Log::info("[SMS Notification] Sent to University ({$uniName}) for App #{$appNo}: {$msgText}");
    }
    /**
 * هل تم اعتماد المسار النظري من قبل اللجنة؟
 */
    public function isTheoreticalApproved(): bool
    {
        return $this->committee_track === 'theoretical' || $this->committee_track === 'نظري';
    }

    /**
     * هل تم اعتماد المسار التطبيقي من قبل اللجنة؟
     */
    public function isAppliedApproved(): bool
    {
        return $this->committee_track === 'applied' || $this->committee_track === 'تطبيقي';
    }

    /**
     * هل تم اعتماد الإنتاج العلمي من قبل اللجنة؟
     */
    public function isScientificProductionApproved(): bool
    {
        return (bool) $this->scientific_production_approved;
    }

    /**
     * مصفوفة التصريف اللغوي المذكر والمؤنث للمرشح
     */
    public function getGenderDictionary()
    {
        return \App\Http\Controllers\Admin\GeneratedDecisionController::getGenderDictionary($this);
    }

    /**
     * حساب مجموع فترات الإقامة المتفرقة بالأعوام والأشهر والأيام التقويمية بدقة
     */
    public static function calculateResidenceSummary($residences): array
    {
        $totalDays = 0;
        $sumY = 0;
        $sumM = 0;
        $sumD = 0;
        $count = 0;

        if ($residences) {
            foreach ($residences as $r) {
                if (!empty($r->entry_date) && !empty($r->exit_date)) {
                    $in = \Carbon\Carbon::parse($r->entry_date)->startOfDay();
                    $out = \Carbon\Carbon::parse($r->exit_date)->startOfDay();
                    if ($out->gte($in)) {
                        $diff = $in->diff($out);
                        $sumY += $diff->y;
                        $sumM += $diff->m;
                        $sumD += $diff->d;
                        $totalDays += (int) $in->diffInDays($out);
                        $count++;
                    }
                }
            }
        }

        if ($sumD >= 30) {
            $sumM += intdiv($sumD, 30);
            $sumD = $sumD % 30;
        }
        if ($sumM >= 12) {
            $sumY += intdiv($sumM, 12);
            $sumM = $sumM % 12;
        }

        return [
            'years'           => $sumY,
            'months'          => $sumM,
            'days'            => $sumD,
            'total_days'      => $totalDays,
            'movements_count' => $count,
        ];
    }

    public function scientificProductionCommittees()
    {
        return $this->hasMany(ScientificProductionCommittee::class, 'application_id')->orderBy('round_number');
    }

    public function latestScientificProductionCommittee()
    {
        return $this->hasOne(ScientificProductionCommittee::class, 'application_id')->latestOfMany('round_number');
    }

    public function scientificProductionEvaluators()
    {
        return $this->hasMany(ScientificProductionEvaluator::class, 'application_id')->orderBy('id');
    }

    public function committeeMembers()
    {
        return $this->hasMany(ApplicationCommitteeMember::class, 'application_id')->orderBy('id');
    }

    public function primaryCommitteeMembers()
    {
        return $this->hasMany(ApplicationCommitteeMember::class, 'application_id')
            ->where('role_type', 'primary')
            ->orderBy('id');
    }

    public function reserveCommitteeMembers()
    {
        return $this->hasMany(ApplicationCommitteeMember::class, 'application_id')
            ->where('role_type', 'reserve')
            ->orderBy('id');
    }

    public function apologizedCommitteeMembers()
    {
        return $this->hasMany(ApplicationCommitteeMember::class, 'application_id')
            ->where('role_type', 'apologized')
            ->orderByDesc('apologized_at')
            ->orderByDesc('id');
    }
}

