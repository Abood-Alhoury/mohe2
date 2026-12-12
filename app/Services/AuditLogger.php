<?php

namespace App\Services;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * الخدمة المركزية لتوثيق سجل العمليات الإدارية والتشغيلية (Audit Log) في قاعدة البيانات.
 */
class AuditLogger
{
    private static ?bool $tableExistsCache = null;
    private static bool $modelAuditSuppressed = false;

    public static function isModelAuditSuppressed(): bool
    {
        return self::$modelAuditSuppressed;
    }

    public static function withoutModelAudit(callable $callback)
    {
        $prev = self::$modelAuditSuppressed;
        self::$modelAuditSuppressed = true;
        try {
            return $callback();
        } finally {
            self::$modelAuditSuppressed = $prev;
        }
    }

    /**
     * مفاتيح حساسة لا تُحفظ قيمها الحقيقية إطلاقاً في سجل العمليات.
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'gemini_api_key',
        '_token',
        '_method',
    ];

    /**
     * تسميات عربية واضحة لأسماء الحقول الشائعة عند عرض الفروقات في سجل العمليات.
     */
    public const FIELD_LABELS = [
        'status'                          => 'حالة الطلب',
        'request_type'                    => 'نوع الطلب',
        'application_no'                  => 'رقم المعاملة',
        'application_purpose'             => 'غرض الطلب',
        'work_university_id'              => 'الجامعة الطالبة',
        'work_faculty'                    => 'الكلية',
        'work_department'                 => 'القسم',
        'committee_track'                 => 'مسار اللجنة',
        'rejection_reason'                => 'سبب عدم الموافقة',
        'interview_date'                  => 'تاريخ المقابلة',
        'interview_time'                  => 'وقت المقابلة',
        'interview_absences_count'        => 'عدد الغيابات عن المقابلة',
        'interview_last_result'           => 'آخر نتيجة مقابلة',
        'scientific_production_approved'  => 'اعتماد الإنتاج العلمي',
        'scientific_production_substatus' => 'حالة الإنتاج العلمي الفرعية',
        'scientific_production_decision_no' => 'رقم قرار الإنتاج العلمي',
        'decision_no'                     => 'رقم القرار',
        'decision_date'                   => 'تاريخ القرار',
        'eligibility_decision_no'         => 'رقم قرار الأهلية',
        'eligibility_decision_date'       => 'تاريخ قرار الأهلية',
        'faculty_member_id'               => 'المقيم',
        'evaluator_name_snapshot'         => 'اسم المقيم',
        'evaluated_at'                    => 'تاريخ التقييم',
        'sent_at'                         => 'تاريخ الإرسال',
        'evaluation_notes'                => 'ملاحظات التقييم',
        'reward_eligible'                 => 'استحقاق المكافأة',
        'reward_amount'                   => 'قيمة المكافأة',
        'payout_status'                   => 'حالة الصرف',
        'payout_reference'                => 'مرجع التحويل',
        'apology_reason'                  => 'سبب الاعتذار',
        'replaced_by_name'                => 'المقيم البديل',
        'name'                            => 'الاسم',
        'full_name'                       => 'الاسم الكامل',
        'email'                           => 'البريد / اسم المستخدم',
        'role_id'                         => 'الصلاحية / الدور',
        'is_active'                       => 'تفعيل الحساب',
        'card_status'                     => 'حالة الحساب',
        'must_change_password'            => 'إلزام تغيير كلمة المرور',
        'delegate_name'                   => 'اسم المندوب',
        'delegate_phone'                  => 'موبايل المندوب',
        'contact_email'                   => 'بريد التواصل',
        'key'                             => 'مفتاح الإعداد',
        'value'                           => 'قيمة الإعداد',
        'academic_rank'                   => 'المرتبة العلمية',
        'university_name'                 => 'الجامعة',
        'specialization'                  => 'الاختصاص العام',
        'exact_specialization'            => 'الاختصاص الدقيق',
        'is_active_for_evaluation'        => 'متاح للتقييم',
        'sham_cash_account'               => 'حساب شام كاش',
    ];

    public static function fieldLabel(string $key): string
    {
        return self::FIELD_LABELS[$key] ?? $key;
    }

    public static function record(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $applicationId = null,
        ?string $applicationNo = null,
        ?User $actor = null
    ): ?AuditLog {
        try {
            if (!self::tableExists()) {
                return null;
            }

            // تجاهل التسجيل أثناء تنفيذ أوامر CLI مثل migrate أو seeders إن لم يوجد مستخدم مسجّل
            $user = $actor ?? Auth::user();
            if (!$user && app()->runningInConsole()) {
                return null;
            }

            $userRole = 'system';
            if ($user) {
                $user->loadMissing('role');
                $userRole = $user->role?->name
                    ?: ((int) $user->role_id === 1 ? 'admin' : ((int) $user->role_id === 2 ? 'university' : 'user'));
            }

            if ($subject instanceof Application) {
                $applicationId ??= (int) $subject->id;
                $applicationNo ??= $subject->application_no ?: ('#' . $subject->id);
            } elseif ($subject && !$applicationId && isset($subject->application_id) && $subject->application_id) {
                $applicationId = (int) $subject->application_id;
            }

            if ($applicationId && !$applicationNo) {
                $applicationNo = Application::where('id', $applicationId)->value('application_no') ?: ('#' . $applicationId);
            }

            $req = app()->bound('request') ? request() : null;
            $routeName = $req?->route()?->getName();

            return AuditLog::create([
                'user_id'        => $user?->id,
                'user_name'      => $user?->name ?? 'النظام',
                'user_email'     => $user?->email,
                'user_role'      => $userRole,
                'action'         => $action,
                'module'         => $module,
                'subject_type'   => $subject ? get_class($subject) : null,
                'subject_id'     => $subject?->getKey(),
                'application_id' => $applicationId,
                'application_no' => $applicationNo,
                'description'    => mb_substr(trim($description), 0, 2000),
                'old_values'     => self::sanitize($oldValues),
                'new_values'     => self::sanitize($newValues),
                'http_method'    => $req ? strtoupper((string) $req->method()) : null,
                'route_name'     => $routeName ? mb_substr((string) $routeName, 0, 160) : null,
                'url'            => $req ? mb_substr((string) $req->fullUrl(), 0, 500) : null,
                'ip_address'     => $req?->ip(),
                'user_agent'     => $req ? mb_substr((string) $req->userAgent(), 0, 300) : null,
            ]);
        } catch (\Throwable $e) {
            // لا نُعطّل أي عملية تشغيلية في حال فشل التوثيق
            return null;
        }
    }

    /**
     * استنتاج القسم الوظيفي من اسم المسار الحالي أو نوع الموديل.
     */
    public static function resolveModuleFromContext(string $fallback = 'system'): string
    {
        $routeName = app()->bound('request') ? (string) (request()->route()?->getName() ?? '') : '';
        if ($routeName !== '') {
            if (str_contains($routeName, 'scientific_production.rewards')) {
                return 'rewards';
            }
            if (str_contains($routeName, 'scientific_production.faculty') || str_contains($routeName, 'faculty_members')) {
                return 'faculty';
            }
            if (str_contains($routeName, 'scientific_production')) {
                return 'scientific_production';
            }
            if (str_contains($routeName, 'committee')) {
                return 'committee';
            }
            if (str_contains($routeName, 'interviews')) {
                return 'interviews';
            }
            if (str_contains($routeName, 'decisions') || str_contains($routeName, 'decision')) {
                return 'decisions';
            }
            if (str_contains($routeName, 'universities') || str_contains($routeName, 'store_admin') || str_contains($routeName, 'delete_user')) {
                return 'users';
            }
            if (str_contains($routeName, 'settings')) {
                return 'settings';
            }
            if (str_contains($routeName, 'applications') || str_contains($routeName, 'apply') || str_contains($routeName, 'upgrades') || str_contains($routeName, 'transfers')) {
                return 'applications';
            }
        }

        return $fallback;
    }

    public static function resetTableCache(): void
    {
        self::$tableExistsCache = null;
    }

    private static function tableExists(): bool
    {
        if (self::$tableExistsCache === null) {
            self::$tableExistsCache = Schema::hasTable('audit_logs');
        }
        return self::$tableExistsCache;
    }

    private static function sanitize(?array $values): ?array
    {
        if (empty($values)) {
            return null;
        }

        $clean = [];
        foreach ($values as $k => $v) {
            $keyLower = strtolower((string) $k);
            if (in_array($keyLower, self::REDACTED_KEYS, true) || str_contains($keyLower, 'password') || str_contains($keyLower, 'secret') || str_contains($keyLower, 'api_key')) {
                $clean[$k] = '[محجوب للأمان]';
                continue;
            }
            if (is_string($v) && mb_strlen($v, 'UTF-8') > 500) {
                $clean[$k] = mb_substr($v, 0, 500, 'UTF-8') . '...';
            } elseif (is_array($v)) {
                $clean[$k] = self::sanitize($v);
            } else {
                $clean[$k] = $v;
            }
        }

        return empty($clean) ? null : $clean;
    }
}
