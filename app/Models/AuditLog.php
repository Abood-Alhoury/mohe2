<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'user_role',
        'action',
        'module',
        'subject_type',
        'subject_id',
        'application_id',
        'application_no',
        'description',
        'old_values',
        'new_values',
        'http_method',
        'route_name',
        'url',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public static function moduleLabels(): array
    {
        return [
            'applications'          => 'طلبات التعادل',
            'committee'             => 'اللجنة العامة',
            'scientific_production' => 'الإنتاج العلمي',
            'interviews'            => 'المقابلات والأهلية',
            'decisions'             => 'إصدار القرارات',
            'faculty'               => 'أعضاء الهيئة التدريسية',
            'rewards'               => 'مكافآت الإنتاج العلمي',
            'users'                 => 'الحسابات والصلاحيات',
            'settings'              => 'إعدادات الموقع',
            'auth'                  => 'تسجيل الدخول والخروج',
            'system'                => 'النظام',
        ];
    }

    public static function actionLabels(): array
    {
        return [
            'created'                 => 'إنشاء',
            'updated'                 => 'تعديل',
            'deleted'                 => 'حذف نهائي',
            'status_changed'          => 'تغيير حالة',
            'committee_decision'      => 'قرار اللجنة العامة',
            'sp_committee_created'    => 'تشكيل لجنة إنتاج علمي',
            'sp_evaluation_recorded'  => 'تسجيل تقييم مقيم',
            'sp_evaluator_apologized' => 'اعتذار واستبدال مقيم',
            'sp_reward_updated'       => 'تحديث مكافأة شام كاش',
            'decision_issued'         => 'إصدار قرار رسمي',
            'settings_updated'        => 'تعديل إعدادات',
            'user_created'            => 'إنشاء حساب',
            'user_updated'            => 'تعديل حساب',
            'user_deleted'            => 'حذف حساب',
            'login'                   => 'تسجيل دخول',
            'logout'                  => 'تسجيل خروج',
            'system_cleanup'          => 'تنظيف تلقائي للبيانات',
        ];
    }

    public static function roleLabels(): array
    {
        return [
            'admin'                 => 'مدير النظام',
            'scientific_production' => 'موظف الإنتاج العلمي',
            'university'            => 'حساب جامعة',
            'system'                => 'النظام',
        ];
    }

    public function getModuleLabelAttribute(): string
    {
        return self::moduleLabels()[$this->module] ?? $this->module;
    }

    public function getActionLabelAttribute(): string
    {
        return self::actionLabels()[$this->action] ?? $this->action;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::roleLabels()[$this->user_role ?? 'system'] ?? ($this->user_role ?: 'النظام');
    }
}
