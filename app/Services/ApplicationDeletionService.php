<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * الخدمة المركزية للحذف النهائي الكامل للمعاملات من النظام.
 *
 * القواعد المعتمدة:
 * - بوابة الجامعة: يُسمح للجامعة بالحذف النهائي في أي مرحلة قبل الأرشفة، ويمتنع الحذف نهائياً متى ما تأرشف الطلب في أرشيف الجامعة.
 * - لوحة الأدمن: يُسمح بحذف الطلب نهائياً من النظام في أي حالة كانت (قيد الإجراء، مقابلات، إنتاج علمي، مرفوض، مؤرشف...).
 * - بعد الحذف النهائي: تُزال كافة السجلات والملفات المرتبطة، وإذا لم يبقَ للمرشح أي معاملات أخرى يُحذف ملفه
 *   من equivalence_profiles ليتمكن من التقديم مجدداً كأنه أول مرة ومن أي جامعة.
 */
class ApplicationDeletionService
{
    /**
     * حذف المعاملة نهائياً من قاعدة البيانات والتخزين مع كامل توابعها.
     *
     * @return array{
     *     application_id: int,
     *     application_no: string,
     *     candidate_name: string,
     *     candidate_purged: bool,
     *     deleted_files_count: int
     * }
     */
    public static function deletePermanently(Application $application): array
    {
        $application->loadMissing(['candidate', 'workUniversity']);

        $appId = (int) $application->id;
        $appNo = (string) ($application->application_no ?: ('#' . $appId));
        $candidateId = $application->candidate_id ? (int) $application->candidate_id : null;
        $candidateName = (string) ($application->candidate?->full_name ?: 'المرشح');
        $oldSnapshot = [
            'application_no'     => $appNo,
            'candidate_name'     => $candidateName,
            'national_id'        => $application->candidate?->national_id,
            'request_type'       => (string) $application->request_type,
            'application_purpose'=> (string) ($application->application_purpose ?? 'new'),
            'status'             => (string) $application->status,
            'university'         => $application->workUniversity?->name,
        ];

        // 1. تجميع كافة مسارات الملفات المرتبطة بالطلب قبل حذفه من قاعدة البيانات
        $filePathsToCheck = [];

        $eduIds = DB::table('educations')
            ->where('application_id', $appId)
            ->pluck('id')
            ->all();

        if (!empty($eduIds)) {
            $attPaths = DB::table('education_attachments')
                ->whereIn('education_id', $eduIds)
                ->whereNotNull('file_path')
                ->pluck('file_path')
                ->all();
            $filePathsToCheck = array_merge($filePathsToCheck, $attPaths);
        }

        if (Schema::hasTable('application_decisions')) {
            $decisions = DB::table('application_decisions')
                ->where('application_id', $appId)
                ->get(['file_path', 'eligibility_file_path']);
            foreach ($decisions as $dec) {
                if (!empty($dec->file_path)) {
                    $filePathsToCheck[] = $dec->file_path;
                }
                if (!empty($dec->eligibility_file_path)) {
                    $filePathsToCheck[] = $dec->eligibility_file_path;
                }
            }
        }

        $committeeIds = [];
        if (Schema::hasTable('scientific_production_committees')) {
            $committees = DB::table('scientific_production_committees')
                ->where('application_id', $appId)
                ->get(['id', 'appeal_file_path', 'signed_decision_file_path', 'generated_zip_path']);
            foreach ($committees as $comm) {
                $committeeIds[] = (int) $comm->id;
                foreach (['appeal_file_path', 'signed_decision_file_path', 'generated_zip_path'] as $col) {
                    if (!empty($comm->{$col})) {
                        $filePathsToCheck[] = $comm->{$col};
                    }
                }
            }
        }

        if (Schema::hasTable('scientific_production_evaluators')) {
            $evalPaths = DB::table('scientific_production_evaluators')
                ->where('application_id', $appId)
                ->whereNotNull('report_file_path')
                ->pluck('report_file_path')
                ->all();
            $filePathsToCheck = array_merge($filePathsToCheck, $evalPaths);
        }

        $filePathsToCheck = array_values(array_unique(array_filter(array_map('trim', $filePathsToCheck))));

        // 2. الحذف الذري الكامل من كافة الجداول المرتبطة داخل معاملة قاعدة بيانات واحدة
        $candidatePurged = false;

        DB::transaction(function () use ($appId, $candidateId, $eduIds, $committeeIds, &$candidatePurged) {
            // فك أي ارتباط من معاملات فرعية تشير إلى هذا الطلب كأب
            if (Schema::hasColumn('applications', 'parent_application_id')) {
                DB::table('applications')
                    ->where('parent_application_id', $appId)
                    ->update(['parent_application_id' => null]);
            }

            if (Schema::hasTable('scientific_production_evaluators')) {
                DB::table('scientific_production_evaluators')
                    ->where('application_id', $appId)
                    ->delete();
                if (!empty($committeeIds)) {
                    DB::table('scientific_production_evaluators')
                        ->whereIn('committee_id', $committeeIds)
                        ->delete();
                }
            }

            if (Schema::hasTable('application_committee_members')) {
                DB::table('application_committee_members')
                    ->where('application_id', $appId)
                    ->delete();
            }

            if (Schema::hasTable('scientific_production_committees')) {
                DB::table('scientific_production_committees')
                    ->where('application_id', $appId)
                    ->delete();
            }

            foreach ([
                'application_decision_drafts',
                'application_decisions',
                'application_messages',
                'application_courses',
                'application_experiences',
            ] as $relTable) {
                if (Schema::hasTable($relTable)) {
                    DB::table($relTable)->where('application_id', $appId)->delete();
                }
            }

            if (!empty($eduIds)) {
                if (Schema::hasTable('education_attachments')) {
                    DB::table('education_attachments')->whereIn('education_id', $eduIds)->delete();
                }
                if (Schema::hasTable('education_residences')) {
                    DB::table('education_residences')->whereIn('education_id', $eduIds)->delete();
                }
            }

            DB::table('educations')->where('application_id', $appId)->delete();
            DB::table('applications')->where('id', $appId)->delete();

            // إذا لم يبقَ للمرشح أي طلبات أخرى في النظام، نحذف ملفه من equivalence_profiles
            // ليتمكن من التقديم لاحقاً كمرشح جديد تماماً ومن أي جامعة دون أي أثر سابق.
            if ($candidateId) {
                $stillHasApps = DB::table('applications')
                    ->where('candidate_id', $candidateId)
                    ->exists();
                if (!$stillHasApps) {
                    DB::table('equivalence_profiles')->where('id', $candidateId)->delete();
                    $candidatePurged = true;
                }
            }
        });

        // 3. تنظيف الملفات غير المشتركة من القرص بعد نجاح الحذف من قاعدة البيانات
        $deletedFilesCount = 0;
        $disk = Storage::disk('public');

        foreach ($filePathsToCheck as $relPath) {
            if ($relPath === '' || str_contains($relPath, '..')) {
                continue;
            }

            // التأكد من عدم استخدام نفس المسار في أي معاملة أخرى (مثلاً في حالات الترقية المرتبطة)
            $referencedInAtts = DB::table('education_attachments')->where('file_path', $relPath)->exists();
            $referencedInDecs = Schema::hasTable('application_decisions') && DB::table('application_decisions')
                ->where(function ($q) use ($relPath) {
                    $q->where('file_path', $relPath)->orWhere('eligibility_file_path', $relPath);
                })->exists();

            if ($referencedInAtts || $referencedInDecs) {
                continue;
            }

            try {
                if ($disk->exists($relPath) && $disk->delete($relPath)) {
                    $deletedFilesCount++;
                }
            } catch (\Throwable $e) {
                // تجاهل تعذر حذف ملف مقفل مؤقتاً دون تعطيل نجاح العملية
            }
        }

        // تنظيف مجلدات المعاملة الفارغة (المرفقات وحزم الإنتاج العلمي)
        foreach (['attachments/' . $appId, 'scientific_production/packages/' . $appId] as $dirRel) {
            try {
                if ($disk->exists($dirRel) && empty($disk->allFiles($dirRel))) {
                    $disk->deleteDirectory($dirRel);
                }
            } catch (\Throwable $e) {
            }
        }

        AuditLogger::record(
            'deleted',
            'applications',
            "حذف الطلب رقم ({$appNo}) للمرشح ({$candidateName}) نهائياً من النظام (كان بحالة: {$oldSnapshot['status']}).",
            $application,
            $oldSnapshot,
            ['candidate_purged' => $candidatePurged, 'deleted_files_count' => $deletedFilesCount],
            $appId,
            $appNo
        );

        return [
            'application_id'      => $appId,
            'application_no'      => $appNo,
            'candidate_name'      => $candidateName,
            'candidate_purged'    => $candidatePurged,
            'deleted_files_count' => $deletedFilesCount,
        ];
    }
}
