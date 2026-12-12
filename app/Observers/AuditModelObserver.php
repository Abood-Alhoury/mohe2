<?php

namespace App\Observers;

use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationStatus;
use App\Models\EquivalenceProfile;
use App\Models\FacultyMember;
use App\Models\LookupCountry;
use App\Models\LookupEducationLevel;
use App\Models\LookupUniversity;
use App\Models\Role;
use App\Models\ScientificProductionCommittee;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * مراقب تلقائي شامل لتوثيق كافة عمليات الإنشاء والتعديل والحذف في سجل العمليات (audit_logs).
 */
class AuditModelObserver
{
    private const IGNORED_COLUMNS = [
        'updated_at',
        'created_at',
        'remember_token',
        'normalized_search_text',
    ];

    public function created(Model $model): void
    {
        if (AuditLogger::isModelAuditSuppressed()) {
            return;
        }

        [$action, $module, $description, $appId, $appNo] = $this->describe('created', $model, [], $model->getAttributes());

        AuditLogger::record(
            $action,
            $module,
            $description,
            $model,
            null,
            $this->extractRelevantAttributes($model, $model->getAttributes()),
            $appId,
            $appNo
        );
    }

    public function updated(Model $model): void
    {
        if (AuditLogger::isModelAuditSuppressed()) {
            return;
        }

        $changes = $model->getChanges();
        foreach (self::IGNORED_COLUMNS as $ignored) {
            unset($changes[$ignored]);
        }

        if (empty($changes)) {
            return;
        }

        $oldValues = [];
        $newValues = [];
        foreach ($changes as $key => $newVal) {
            $oldVal = $model->getOriginal($key);

            if ($model instanceof Application && $key === 'status') {
                $oldVal = $this->resolveStatusLabel($oldVal);
                $newVal = $this->resolveStatusLabel($newVal);
            } elseif ($model instanceof User && $key === 'role_id') {
                $oldVal = $this->resolveRoleLabel($oldVal);
                $newVal = $this->resolveRoleLabel($newVal);
            }

            if ($oldVal === $newVal) {
                continue;
            }

            $oldValues[$key] = $oldVal;
            $newValues[$key] = $newVal;
        }

        if (empty($newValues)) {
            return;
        }

        [$action, $module, $description, $appId, $appNo] = $this->describe('updated', $model, $oldValues, $newValues);

        AuditLogger::record(
            $action,
            $module,
            $description,
            $model,
            $oldValues,
            $newValues,
            $appId,
            $appNo
        );
    }

    public function deleted(Model $model): void
    {
        if (AuditLogger::isModelAuditSuppressed()) {
            return;
        }

        [$action, $module, $description, $appId, $appNo] = $this->describe('deleted', $model, $model->getAttributes(), []);

        AuditLogger::record(
            $action,
            $module,
            $description,
            $model,
            $this->extractRelevantAttributes($model, $model->getAttributes()),
            null,
            $appId,
            $appNo
        );
    }

    private function describe(string $event, Model $model, array $old, array $new): array
    {
        $appId = null;
        $appNo = null;

        if ($model instanceof Application) {
            $appId = (int) $model->id;
            $appNo = $model->application_no ?: ('#' . $model->id);
            $candName = $model->candidate?->full_name;
            $suffix = $candName ? " للمرشح ({$candName})" : '';
            $module = AuditLogger::resolveModuleFromContext('applications');

            if ($event === 'created') {
                return ['created', $module, "إنشاء طلب جديد رقم ({$appNo}){$suffix} — نوع الطلب: {$model->request_type}.", $appId, $appNo];
            }
            if ($event === 'deleted') {
                return ['deleted', $module, "حذف الطلب رقم ({$appNo}){$suffix}.", $appId, $appNo];
            }
            if (array_key_exists('status', $new)) {
                $from = $old['status'] ?? '---';
                $to = $new['status'] ?? '---';
                return ['status_changed', $module, "تعديل حالة الطلب ({$appNo}){$suffix} من ({$from}) إلى ({$to}).", $appId, $appNo];
            }
            $fieldsAr = implode('، ', array_map(fn ($k) => AuditLogger::fieldLabel($k), array_keys($new)));
            return ['updated', $module, "تعديل بيانات الطلب ({$appNo}){$suffix} — الحقول: {$fieldsAr}.", $appId, $appNo];
        }

        if ($model instanceof ApplicationDecision) {
            $appId = $model->application_id ? (int) $model->application_id : null;
            $appNo = $model->application?->application_no ?: ($appId ? ('#' . $appId) : null);
            $decNo = $model->decision_no ?: '---';
            $desc = match ($event) {
                'created' => "إصدار واعتماد القرار الرسمي رقم ({$decNo}) للطلب ({$appNo}).",
                'deleted' => "حذف سجل القرار رقم ({$decNo}) للطلب ({$appNo}).",
                default   => "تعديل بيانات القرار رقم ({$decNo}) للطلب ({$appNo}).",
            };
            return [$event === 'created' ? 'decision_issued' : $event, 'decisions', $desc, $appId, $appNo];
        }

        if ($model instanceof ScientificProductionCommittee) {
            $appId = $model->application_id ? (int) $model->application_id : null;
            $appNo = $model->application?->application_no ?: ($appId ? ('#' . $appId) : null);
            $roundTitle = ((int) $model->round_number === 2) ? 'لجنة التظلم' : 'اللجنة الأساسية';
            $desc = match ($event) {
                'created' => "تشكيل ({$roundTitle}) للإنتاج العلمي للطلب ({$appNo}) — قرار رقم (" . ($model->decision_no ?: 'مسودة') . ").",
                'deleted' => "حذف ({$roundTitle}) للإنتاج العلمي للطلب ({$appNo}).",
                default   => "تحديث بيانات ({$roundTitle}) للإنتاج العلمي للطلب ({$appNo}).",
            };
            return [$event === 'created' ? 'sp_committee_created' : $event, 'scientific_production', $desc, $appId, $appNo];
        }

        if ($model instanceof ScientificProductionEvaluator) {
            $appId = $model->application_id ? (int) $model->application_id : null;
            $appNo = $model->application?->application_no ?: ($appId ? ('#' . $appId) : null);
            $docName = $model->evaluator_name_snapshot ?: 'مقيم';

            if ($event === 'created') {
                return ['created', 'scientific_production', "تكليف المقيم ({$docName}) ضمن لجنة الإنتاج العلمي للطلب ({$appNo}).", $appId, $appNo];
            }
            if ($event === 'deleted') {
                return ['deleted', 'scientific_production', "حذف سجل المقيم ({$docName}) من الطلب ({$appNo}).", $appId, $appNo];
            }
            if (array_key_exists('payout_status', $new) || array_key_exists('reward_eligible', $new)) {
                $payoutTxt = ($new['payout_status'] ?? $model->payout_status) === 'paid' ? 'مصروف عبر شام كاش' : 'غير مصروف';
                return ['sp_reward_updated', 'rewards', "تحديث حالة مكافأة المقيم ({$docName}) للطلب ({$appNo}) — ({$payoutTxt}).", $appId, $appNo];
            }
            if (array_key_exists('status', $new) && in_array($new['status'], ['positive', 'negative'], true)) {
                $resLabel = $new['status'] === 'positive' ? 'إيجابي (يرقى)' : 'سلبي (لا يرقى)';
                return ['sp_evaluation_recorded', 'scientific_production', "تسجيل تقييم المقيم ({$docName}) للطلب ({$appNo}): {$resLabel}.", $appId, $appNo];
            }
            return ['updated', 'scientific_production', "تعديل بيانات تكليف المقيم ({$docName}) للطلب ({$appNo}).", $appId, $appNo];
        }

        if ($model instanceof FacultyMember) {
            $name = $model->full_name ?: ('#' . $model->id);
            $desc = match ($event) {
                'created' => "إضافة عضو هيئة تدريسية جديد ({$name}) إلى دليل المحكمين.",
                'deleted' => "حذف عضو الهيئة التدريسية ({$name}) من دليل المحكمين.",
                default   => "تعديل بيانات عضو الهيئة التدريسية ({$name}).",
            };
            return [$event, 'faculty', $desc, null, null];
        }

        if ($model instanceof User) {
            $uName = $model->name ?: $model->email;
            $action = match ($event) {
                'created' => 'user_created',
                'deleted' => 'user_deleted',
                default   => 'user_updated',
            };
            $desc = match ($event) {
                'created' => "إنشاء حساب جديد ({$uName} — {$model->email}).",
                'deleted' => "حذف الحساب ({$uName} — {$model->email}).",
                default   => "تعديل بيانات الحساب ({$uName} — {$model->email}).",
            };
            return [$action, 'users', $desc, null, null];
        }

        if ($model instanceof SiteSetting) {
            $key = (string) $model->key;
            $desc = "تعديل إعداد المنصة ({$key}).";
            return ['settings_updated', 'settings', $desc, null, null];
        }

        if ($model instanceof LookupUniversity) {
            $name = $model->name ?: ('#' . $model->id);
            $desc = match ($event) {
                'created' => "إضافة جامعة جديدة إلى الدليل: ({$name}).",
                'deleted' => "حذف الجامعة من الدليل: ({$name}).",
                default   => "تعديل بيانات الجامعة: ({$name}).",
            };
            return [$event, 'settings', $desc, null, null];
        }

        if ($model instanceof LookupCountry) {
            $name = $model->name ?: ('#' . $model->id);
            $desc = match ($event) {
                'created' => "إضافة دولة جديدة: ({$name}).",
                'deleted' => "حذف دولة من الدليل: ({$name}).",
                default   => "تعديل بيانات الدولة: ({$name}).",
            };
            return [$event, 'settings', $desc, null, null];
        }

        if ($model instanceof LookupEducationLevel) {
            $name = $model->name ?: ('#' . $model->id);
            $desc = match ($event) {
                'created' => "إضافة مرتبة علمية جديدة: ({$name}).",
                'deleted' => "حذف مرتبة علمية: ({$name}).",
                default   => "تعديل المرتبة العلمية: ({$name}).",
            };
            return [$event, 'settings', $desc, null, null];
        }

        if ($model instanceof EquivalenceProfile) {
            $name = $model->full_name ?: ('#' . $model->id);
            $desc = match ($event) {
                'created' => "تسجيل ملف مرشح جديد: ({$name}).",
                'deleted' => "حذف ملف المرشح: ({$name}).",
                default   => "تعديل البيانات الشخصية للمرشح: ({$name}).",
            };
            return [$event, AuditLogger::resolveModuleFromContext('applications'), $desc, null, null];
        }

        $short = class_basename($model);
        return [$event, AuditLogger::resolveModuleFromContext('system'), "عملية ({$event}) على ({$short} #{$model->getKey()}).", null, null];
    }

    private function extractRelevantAttributes(Model $model, array $attrs): array
    {
        foreach (self::IGNORED_COLUMNS as $ignored) {
            unset($attrs[$ignored]);
        }
        if ($model instanceof Application && isset($attrs['status'])) {
            $attrs['status'] = $this->resolveStatusLabel($attrs['status']);
        }
        return $attrs;
    }

    private function resolveStatusLabel($val): string
    {
        if (is_numeric($val)) {
            return (string) (ApplicationStatus::find((int) $val)?->name ?? $val);
        }
        return (string) $val;
    }

    private function resolveRoleLabel($val): string
    {
        if (is_numeric($val)) {
            return (string) (Role::find((int) $val)?->name ?? $val);
        }
        return (string) $val;
    }
}
