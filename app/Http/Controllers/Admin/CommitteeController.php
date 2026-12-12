<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class CommitteeController extends Controller
{
    /**
     * عرض قائمة طلبات اللجنة العامة
     */
    public function index(Request $request)
    {
        $committeeApps = Application::where('status', 'لجنة عامة')
            ->orWhere('status', 4)
            ->with(['candidate', 'workUniversity', 'educations.level', 'educations.university', 'educations.country'])
            ->latest('id')
            ->get();

        $totalCount = $committeeApps->count();
        $pendingCount = $totalCount;
        $approvedCount = Application::whereIn('status', ['بانتظار المقابلة', 'بانتظار إصدار القرار', 'بانتظار لجنة إنتاج علمي', 'تم الصدور'])->count();
        $rejectedCount = Application::where('status', 'مرفوض')->count();

        return view('admin.committee.index', compact('committeeApps', 'totalCount', 'pendingCount', 'approvedCount', 'rejectedCount'));
    }

    /**
     * البت المباشر في قرار اللجنة العامة (موافقة ✓ أو رفض ✕ فقط)
     * عند الموافقة ينتقل الطلب تلقائياً للخطوة التالية حسب نوع الطلب:
     * - الدكتوراه (داخلية وخارجية) ← بانتظار لجنة إنتاج علمي
     * - الماجستير النظري (داخلي / ترقية خارجي) ← بانتظار المقابلة
     * - الماجستير التطبيقي / السماح بالتدريس ← بانتظار إصدار القرار
     */
    public function decide(Request $request, $id)
    {
        $application = Application::with(['candidate', 'educations'])->findOrFail($id);
        $oldStatus = (string) $application->status;

        $action = trim((string) ($request->input('decision_action') ?? $request->input('decision') ?? ''));

        // 1. في حال الرفض
        if (in_array($action, ['rejected', 'رفض'], true)) {
            $reason = trim((string) $request->input('rejection_reason', ''))
                ?: 'تم رفض المعادلة بقرار من اللجنة العامة لعدم استيفاء الشروط.';

            $application = AuditLogger::withoutModelAudit(function () use ($application, $reason) {
                $application->update([
                    'status'              => 'مرفوض',
                    'committee_track'     => 'general_committee',
                    'experience_approved' => false,
                    'rejection_reason'    => $reason,
                ]);
                return $application;
            });

            $application->notifyUniversityOfStatusChange('مرفوض', $reason);

            AuditLogger::record(
                'committee_decision',
                'committee',
                'قرار اللجنة العامة (عدم موافقة / رفض) للطلب #' . ($application->application_no ?? $application->id) . ' للمرشح (' . ($application->candidate?->full_name ?? '---') . ').',
                $application,
                ['status' => $oldStatus],
                ['status' => 'مرفوض', 'committee_track' => 'general_committee', 'rejection_reason' => $reason],
                $application->id,
                $application->application_no
            );

            return redirect()->route('admin.committee.index')
                ->with('action_banner', [
                    'variant'        => 'danger',
                    'title'          => 'تم تسجيل عدم الموافقة للطلب (#' . ($application->application_no ?? $application->id) . ') ونقله إلى إصدار القرارات',
                    'message'        => 'اختفى الطلب من جدول اللجنة العامة وأصبح جاهزاً في (إصدار القرارات ← قرارات عدم الموافقة) لتوليد الكتاب وتوقيعه وختمه ثم أرشفته.',
                    'generate_url'   => route('admin.reports.generate_decision', $application->id),
                    'generate_label' => 'توليد / Word كتاب عدم الموافقة',
                    'issue_url'      => route('admin.rejected_decisions.index', ['app_id' => $application->id]),
                    'issue_label'    => 'الانتقال لإصدار القرارات (رفع المختوم)',
                ]);
        }

        // 2. في حال الموافقة — التوجيه التلقائي للمرحلة التالية حسب نوع الطلب
        if ($application->requiresScientificProduction()) {
            $nextStatus = 'بانتظار لجنة إنتاج علمي';
            AuditLogger::withoutModelAudit(fn () => $application->update([
                'status'                          => $nextStatus,
                'committee_track'                 => 'scientific_production',
                'scientific_production_substatus' => 'awaiting_committee',
                'rejection_reason'                => null,
            ]));
            $phdLabel = $application->isInternalDoctorate() ? 'الدكتوراه الداخلية' : 'الدكتوراه الخارجية';
            $msg = "تمت موافقة اللجنة العامة على طلب {$phdLabel} وإحالته مباشرةً إلى (لجنة الإنتاج العلمي).";
        } elseif ($application->requiresEligibility()) {
            $nextStatus = 'بانتظار المقابلة';
            AuditLogger::withoutModelAudit(fn () => $application->update([
                'status'              => $nextStatus,
                'committee_track'     => 'theoretical',
                'experience_approved' => true,
                'rejection_reason'    => null,
            ]));
            $msg = 'تمت موافقة اللجنة العامة على الطلب ونقله مباشرةً إلى (بانتظار المقابلة).';
        } else {
            $nextStatus = 'بانتظار إصدار القرار';
            AuditLogger::withoutModelAudit(fn () => $application->update([
                'status'              => $nextStatus,
                'committee_track'     => 'applied',
                'experience_approved' => false,
                'rejection_reason'    => null,
            ]));
            $msg = 'تمت موافقة اللجنة العامة على الطلب ونقله مباشرةً إلى (بانتظار إصدار القرار).';
        }

        $application->notifyUniversityOfStatusChange($nextStatus);

        AuditLogger::record(
            'committee_decision',
            'committee',
            'قرار اللجنة العامة (موافقة) للطلب #' . ($application->application_no ?? $application->id) . ' للمرشح (' . ($application->candidate?->full_name ?? '---') . ') وتحويله إلى (' . $nextStatus . ').',
            $application,
            ['status' => $oldStatus],
            ['status' => $nextStatus, 'committee_track' => $application->committee_track],
            $application->id,
            $application->application_no
        );

        return redirect()->route('admin.committee.index')->with('success', $msg);
    }
}
