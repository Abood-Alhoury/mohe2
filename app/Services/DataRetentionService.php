<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ApplicationMessage;
use App\Models\ApplicationStatus;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * خدمة سياسة الاحتفاظ والتنظيف التلقائي للبيانات (Data Retention & Pruning).
 *
 * القواعد المعتمدة:
 * 1. محادثات المعاملات المؤرشفة: حذف تلقائي بعد 30 يوماً من تاريخ الأرشفة.
 * 2. سجل العمليات (audit_logs): حذف ربع سنوي كل 4 أشهر (120 يوماً) بعد حفظ نسخة أرشيفية CSV كاملة.
 * 3. الإشعارات التلقائية المقروءة: حذف تلقائي بعد 30 يوماً.
 * 4. المسودات المهملة: حذف تلقائي للمسودات غير المعدّلة منذ أكثر من 30 يوماً مع ملفاتها المرفقة.
 */
class DataRetentionService
{
    public const ARCHIVED_MESSAGES_DAYS = 30;
    public const AUDIT_LOGS_MONTHS      = 4;
    public const READ_NOTIFICATIONS_DAYS = 30;
    public const ABANDONED_DRAFTS_DAYS  = 30;
    public const ORPHAN_FILES_MIN_AGE_DAYS = 7;

    public const AUDIT_ARCHIVE_SUBDIR = 'archives/audit_logs';
    public const LAST_RUN_SETTING_KEY = 'data_retention_last_run_at';

    /**
     * تنفيذ كافة مهام التنظيف المعتمدة وإرجاع ملخص مفصّل.
     *
     * @return array{
     *     dry_run: bool,
     *     executed_at: string,
     *     archived_messages: array{applications_cleaned: int, messages_deleted: int, orphan_messages_deleted: int},
     *     audit_logs: array{deleted: int, security_logs_deleted: int, archive_file: ?string},
     *     read_notifications: array{deleted: int},
     *     abandoned_drafts: array{drafts_deleted: int, files_deleted: int},
     *     total_removed: int
     * }
     */
    public static function runAll(bool $dryRun = false): array
    {
        $archivedMessages = self::pruneArchivedApplicationMessages($dryRun);
        $readNotifications = self::pruneReadNotifications($dryRun);
        $abandonedDrafts = self::pruneAbandonedDrafts($dryRun);
        $orphanFiles = self::pruneOrphanPublicFiles($dryRun);
        $auditLogs = self::pruneAuditLogsWithCsvBackup($dryRun);

        $totalRemoved =
            $archivedMessages['messages_deleted']
            + $archivedMessages['orphan_messages_deleted']
            + $readNotifications['deleted']
            + $abandonedDrafts['drafts_deleted']
            + $orphanFiles['files_deleted']
            + $auditLogs['deleted']
            + $auditLogs['security_logs_deleted'];

        $summary = [
            'dry_run'            => $dryRun,
            'executed_at'        => now()->format('Y-m-d H:i:s'),
            'archived_messages'  => $archivedMessages,
            'audit_logs'         => $auditLogs,
            'read_notifications' => $readNotifications,
            'abandoned_drafts'   => $abandonedDrafts,
            'orphan_files'       => $orphanFiles,
            'total_removed'      => $totalRemoved,
        ];

        if (!$dryRun) {
            try {
                AuditLogger::withoutModelAudit(function () use ($summary) {
                    SiteSetting::set(self::LAST_RUN_SETTING_KEY, $summary['executed_at']);
                });
            } catch (\Throwable $e) {
                Log::warning('Failed to persist data_retention_last_run_at: ' . $e->getMessage());
            }

            if ($totalRemoved > 0) {
                $parts = [];
                if ($archivedMessages['messages_deleted'] > 0) {
                    $parts[] = "محادثات مؤرشفة: {$archivedMessages['messages_deleted']} رسالة ({$archivedMessages['applications_cleaned']} معاملة)";
                }
                if ($archivedMessages['orphan_messages_deleted'] > 0) {
                    $parts[] = "رسائل يتيمة: {$archivedMessages['orphan_messages_deleted']}";
                }
                if ($readNotifications['deleted'] > 0) {
                    $parts[] = "إشعارات مقروءة: {$readNotifications['deleted']}";
                }
                if ($abandonedDrafts['drafts_deleted'] > 0) {
                    $parts[] = "مسودات مهملة: {$abandonedDrafts['drafts_deleted']} ({$abandonedDrafts['files_deleted']} ملف)";
                }
                if ($orphanFiles['files_deleted'] > 0) {
                    $parts[] = "ملفات يتيمة: {$orphanFiles['files_deleted']} ({$orphanFiles['freed_kb']} KB)";
                }
                if ($auditLogs['deleted'] > 0) {
                    $archiveTxt = $auditLogs['archive_file'] ? " — نسخة CSV: {$auditLogs['archive_file']}" : '';
                    $parts[] = "سجل العمليات: {$auditLogs['deleted']} سجل{$archiveTxt}";
                }

                AuditLogger::record(
                    'system_cleanup',
                    'system',
                    'تنفيذ التنظيف التلقائي للبيانات القديمة (' . implode(' | ', $parts) . ')',
                    null,
                    null,
                    $summary
                );
            }
        }

        return $summary;
    }

    /**
     * 1. حذف محادثات المعاملات المؤرشفة بعد مرور 30 يوماً من تاريخ الأرشفة.
     */
    public static function pruneArchivedApplicationMessages(bool $dryRun = false): array
    {
        if (!Schema::hasTable('application_messages') || !Schema::hasTable('applications')) {
            return ['applications_cleaned' => 0, 'messages_deleted' => 0, 'orphan_messages_deleted' => 0];
        }

        $cutoff = now()->subDays(self::ARCHIVED_MESSAGES_DAYS);

        // أ. تنظيف الرسائل اليتيمة لمعاملات لم تعد موجودة
        $orphanQuery = DB::table('application_messages')
            ->whereNotIn('application_id', function ($sub) {
                $sub->select('id')->from('applications');
            });
        $orphanCount = (int) $orphanQuery->count();
        if (!$dryRun && $orphanCount > 0) {
            $orphanQuery->delete();
        }

        // ب. جلب المعاملات المؤرشفة التي ما زالت تملك رسائل
        $archivedStatusIds = [];
        if (Schema::hasTable('application_statuses')) {
            $archivedStatusIds = ApplicationStatus::whereIn('name', ['تم الصدور', 'مرفوض', 'موافقة'])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }
        $archivedValues = array_values(array_unique(array_merge(
            $archivedStatusIds,
            array_map('strval', $archivedStatusIds),
            [8, '8', 9, '9', 10, '10', 'تم الصدور', 'مرفوض', 'موافقة']
        )));

        $appIdsWithMessages = DB::table('application_messages')
            ->select('application_id')
            ->distinct()
            ->pluck('application_id')
            ->all();

        if (empty($appIdsWithMessages)) {
            return [
                'applications_cleaned'    => 0,
                'messages_deleted'        => 0,
                'orphan_messages_deleted' => $orphanCount,
            ];
        }

        $archivedApps = DB::table('applications')
            ->whereIn('id', $appIdsWithMessages)
            ->whereIn('status', $archivedValues)
            ->get(['id', 'updated_at']);

        $decisionsLatest = [];
        if (Schema::hasTable('application_decisions') && $archivedApps->isNotEmpty()) {
            $decisionsLatest = DB::table('application_decisions')
                ->whereIn('application_id', $archivedApps->pluck('id')->all())
                ->selectRaw('application_id, MAX(created_at) as latest_decision_at')
                ->groupBy('application_id')
                ->pluck('latest_decision_at', 'application_id')
                ->all();
        }

        $messagesLatest = DB::table('application_messages')
            ->whereIn('application_id', $archivedApps->pluck('id')->all())
            ->selectRaw('application_id, MAX(created_at) as latest_msg_at, COUNT(*) as msg_count')
            ->groupBy('application_id')
            ->get()
            ->keyBy('application_id');

        $eligibleAppIds = [];
        $messagesToDelete = 0;

        foreach ($archivedApps as $app) {
            $archivedAtRaw = $decisionsLatest[$app->id] ?? $app->updated_at;
            if (!$archivedAtRaw) {
                continue;
            }

            $archivedAt = Carbon::parse($archivedAtRaw);
            $msgMeta = $messagesLatest->get($app->id);
            $latestMsgAt = $msgMeta && $msgMeta->latest_msg_at ? Carbon::parse($msgMeta->latest_msg_at) : null;

            // لا تُحذف المحادثة إلا بعد مضي 30 يوماً كاملة من الأرشفة ومن آخر رسالة فيها
            if ($archivedAt->lte($cutoff) && (!$latestMsgAt || $latestMsgAt->lte($cutoff))) {
                $eligibleAppIds[] = (int) $app->id;
                $messagesToDelete += (int) ($msgMeta->msg_count ?? 0);
            }
        }

        if (!$dryRun && !empty($eligibleAppIds)) {
            foreach (array_chunk($eligibleAppIds, 200) as $chunk) {
                DB::table('application_messages')->whereIn('application_id', $chunk)->delete();
            }
        }

        return [
            'applications_cleaned'    => count($eligibleAppIds),
            'messages_deleted'        => $messagesToDelete,
            'orphan_messages_deleted' => $orphanCount,
        ];
    }

    /**
     * 2. حذف الإشعارات التلقائية المقروءة الأقدم من 30 يوماً
     *    (مع الحفاظ التام على رسائل المحادثات البشرية للمعاملات الجارية غير المؤرشفة).
     */
    public static function pruneReadNotifications(bool $dryRun = false): array
    {
        $cutoff = now()->subDays(self::READ_NOTIFICATIONS_DAYS);
        $deleted = 0;

        if (Schema::hasTable('application_messages')) {
            $autoPatterns = [
                '%[تحديث حالة الطلب]%',
                '%[إشعار رسمي%',
                '%[استكمال وتعديل وثائق]%',
                '%[إشعار%',
                '%[تأكيد%',
                '%[إلغاء%',
            ];

            $query = DB::table('application_messages')
                ->where('is_read', true)
                ->where('created_at', '<=', $cutoff)
                ->where(function ($q) use ($autoPatterns) {
                    foreach ($autoPatterns as $pattern) {
                        $q->orWhere('message', 'like', $pattern);
                    }
                });

            $count = (int) $query->count();
            if (!$dryRun && $count > 0) {
                $query->delete();
            }
            $deleted += $count;
        }

        // دعم جدول notifications القياسي في Laravel إن وجد
        if (Schema::hasTable('notifications')) {
            $stdQuery = DB::table('notifications')
                ->whereNotNull('read_at')
                ->where('read_at', '<=', $cutoff);
            $stdCount = (int) $stdQuery->count();
            if (!$dryRun && $stdCount > 0) {
                $stdQuery->delete();
            }
            $deleted += $stdCount;
        }

        return ['deleted' => $deleted];
    }

    /**
     * 3. حذف المسودات المهملة غير المعدّلة منذ أكثر من 30 يوماً مع مرفقاتها بالكامل.
     */
    public static function pruneAbandonedDrafts(bool $dryRun = false): array
    {
        if (!Schema::hasTable('applications')) {
            return ['drafts_deleted' => 0, 'files_deleted' => 0];
        }

        $cutoff = now()->subDays(self::ABANDONED_DRAFTS_DAYS);
        $draftStatusId = Schema::hasTable('application_statuses')
            ? (int) (ApplicationStatus::where('name', 'مسودة')->value('id') ?? 1)
            : 1;

        $drafts = Application::query()
            ->whereIn('status', [$draftStatusId, (string) $draftStatusId, 'مسودة'])
            ->where('updated_at', '<=', $cutoff)
            ->get();

        if ($dryRun) {
            return [
                'drafts_deleted' => $drafts->count(),
                'files_deleted'  => 0,
            ];
        }

        $draftsDeleted = 0;
        $filesDeleted = 0;

        AuditLogger::withoutModelAudit(function () use ($drafts, &$draftsDeleted, &$filesDeleted) {
            foreach ($drafts as $draft) {
                try {
                    $result = ApplicationDeletionService::deletePermanently($draft);
                    $draftsDeleted++;
                    $filesDeleted += (int) ($result['deleted_files_count'] ?? 0);
                } catch (\Throwable $e) {
                    Log::warning("Failed to prune abandoned draft #{$draft->id}: " . $e->getMessage());
                }
            }
        });

        return [
            'drafts_deleted' => $draftsDeleted,
            'files_deleted'  => $filesDeleted,
        ];
    }

    /**
     * 5. تنظيف الملفات اليتيمة على القرص (داخل attachments / decisions / scientific_production)
     *    التي لم تعد مرتبطة بأي سجل في قاعدة البيانات ومضى على تعديلها 7 أيام على الأقل.
     *
     * @return array{files_deleted: int, freed_kb: float}
     */
    public static function pruneOrphanPublicFiles(bool $dryRun = false, int $minAgeDays = self::ORPHAN_FILES_MIN_AGE_DAYS): array
    {
        $publicRoot = storage_path('app' . DIRECTORY_SEPARATOR . 'public');
        if (!is_dir($publicRoot)) {
            return ['files_deleted' => 0, 'freed_kb' => 0.0];
        }

        $normalize = static function (?string $raw): string {
            $p = str_replace('\\', '/', trim((string) $raw));
            $p = ltrim($p, '/');
            if (str_starts_with($p, 'storage/')) {
                $p = substr($p, strlen('storage/'));
            } elseif (str_starts_with($p, 'public/')) {
                $p = substr($p, strlen('public/'));
            }
            return mb_strtolower($p);
        };

        $referenced = [];
        $collect = static function (iterable $paths) use (&$referenced, $normalize): void {
            foreach ($paths as $path) {
                $norm = $normalize($path);
                if ($norm !== '') {
                    $referenced[$norm] = true;
                }
            }
        };

        if (Schema::hasTable('education_attachments')) {
            $collect(DB::table('education_attachments')->whereNotNull('file_path')->pluck('file_path'));
        }
        if (Schema::hasTable('application_decisions')) {
            $rows = DB::table('application_decisions')->get(['file_path', 'eligibility_file_path']);
            foreach ($rows as $row) {
                $collect([$row->file_path ?? null, $row->eligibility_file_path ?? null]);
            }
        }
        if (Schema::hasTable('scientific_production_committees')) {
            $rows = DB::table('scientific_production_committees')->get([
                'appeal_file_path',
                'signed_decision_file_path',
                'generated_zip_path',
            ]);
            foreach ($rows as $row) {
                $collect([
                    $row->appeal_file_path ?? null,
                    $row->signed_decision_file_path ?? null,
                    $row->generated_zip_path ?? null,
                ]);
            }
        }
        if (Schema::hasTable('scientific_production_evaluators')) {
            $collect(DB::table('scientific_production_evaluators')->whereNotNull('report_file_path')->pluck('report_file_path'));
        }

        $cutoffTs = now()->subDays(max(0, $minAgeDays))->timestamp;
        $managedDirs = ['attachments', 'decisions', 'scientific_production'];

        $deletedFiles = 0;
        $freedBytes = 0;

        foreach ($managedDirs as $subDir) {
            $scanPath = $publicRoot . DIRECTORY_SEPARATOR . $subDir;
            if (!is_dir($scanPath)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($scanPath, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($iterator as $item) {
                $fullPath = $item->getPathname();
                $basename = $item->getFilename();

                if (str_starts_with($basename, '.')) {
                    continue;
                }

                if ($item->isDir()) {
                    if (!$dryRun) {
                        $entries = @scandir($fullPath);
                        if (is_array($entries) && count(array_diff($entries, ['.', '..'])) === 0) {
                            @rmdir($fullPath);
                        }
                    }
                    continue;
                }

                if (!$item->isFile()) {
                    continue;
                }

                $mtime = (int) $item->getMTime();
                if ($minAgeDays > 0 && $mtime > $cutoffTs) {
                    continue;
                }

                $relPath = ltrim(str_replace('\\', '/', substr($fullPath, strlen($publicRoot))), '/');
                $normRel = $normalize($relPath);

                if (isset($referenced[$normRel])) {
                    continue;
                }

                $fileSize = (int) $item->getSize();
                if (!$dryRun) {
                    if (@unlink($fullPath)) {
                        $deletedFiles++;
                        $freedBytes += $fileSize;
                    }
                } else {
                    $deletedFiles++;
                    $freedBytes += $fileSize;
                }
            }
        }

        return [
            'files_deleted' => $deletedFiles,
            'freed_kb'      => round($freedBytes / 1024, 1),
        ];
    }

    /**
     * 4. أرشفة وحذف سجل العمليات (audit_logs) الأقدم من 4 أشهر (ربع سنوي)
     *    مع حفظ نسخة CSV كاملة بترميز UTF-8 BOM قبل تنفيذ أي حذف.
     */
    public static function pruneAuditLogsWithCsvBackup(bool $dryRun = false): array
    {
        $cutoff = now()->subMonths(self::AUDIT_LOGS_MONTHS);
        $deletedCount = 0;
        $securityDeleted = 0;
        $archiveFilename = null;

        if (Schema::hasTable('audit_logs')) {
            $oldQuery = AuditLog::query()->where('created_at', '<=', $cutoff);
            $count = (int) $oldQuery->count();

            if ($count > 0) {
                if ($dryRun) {
                    $deletedCount = $count;
                } else {
                    $range = DB::table('audit_logs')
                        ->where('created_at', '<=', $cutoff)
                        ->selectRaw('MIN(created_at) as min_dt, MAX(created_at) as max_dt, MAX(id) as max_id')
                        ->first();

                    $minDate = $range && $range->min_dt ? Carbon::parse($range->min_dt)->format('Y-m-d') : 'start';
                    $maxDate = $range && $range->max_dt ? Carbon::parse($range->max_dt)->format('Y-m-d') : $cutoff->format('Y-m-d');
                    $maxId = (int) ($range->max_id ?? 0);

                    $dir = self::auditArchiveDirectory();
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }

                    $archiveFilename = sprintf(
                        'audit_logs_%s_to_%s_%s.csv',
                        $minDate,
                        $maxDate,
                        now()->format('Ymd_His')
                    );
                    $fullPath = $dir . DIRECTORY_SEPARATOR . $archiveFilename;

                    $handle = fopen($fullPath, 'wb');
                    if ($handle === false) {
                        throw new \RuntimeException('تعذر إنشاء ملف النسخة الاحتياطية لسجل العمليات: ' . $fullPath);
                    }

                    // UTF-8 BOM لفتح الملف بسلاسة تامة في Microsoft Excel بالعربية
                    fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                    fputcsv($handle, [
                        '#',
                        'التاريخ والوقت',
                        'المستخدم / الموظف',
                        'البريد / المعرّف',
                        'الصلاحية',
                        'القسم',
                        'نوع العملية',
                        'رقم المعاملة',
                        'تفاصيل العملية',
                        'القيم السابقة',
                        'القيم الجديدة',
                        'عنوان IP',
                        'الرابط',
                    ], ',', '"', '\\');

                    AuditLog::query()
                        ->where('created_at', '<=', $cutoff)
                        ->where('id', '<=', $maxId)
                        ->orderBy('id')
                        ->chunkById(500, function ($rows) use ($handle) {
                            foreach ($rows as $log) {
                                fputcsv($handle, [
                                    $log->id,
                                    $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '---',
                                    $log->user_name ?: 'النظام',
                                    $log->user_email ?: '---',
                                    $log->role_label,
                                    $log->module_label,
                                    $log->action_label,
                                    $log->application_no ?: '---',
                                    $log->description,
                                    $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '',
                                    $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '',
                                    $log->ip_address ?: '---',
                                    $log->url ?: '---',
                                ], ',', '"', '\\');
                            }
                        });

                    fclose($handle);

                    // التأكد القطعي من حفظ النسخة الاحتياطية على القرص قبل الحذف
                    if (!is_file($fullPath) || filesize($fullPath) < 10) {
                        throw new \RuntimeException('فشل التحقق من سلامة ملف أرشيف سجل العمليات؛ تم إلغاء الحذف حفاظاً على البيانات.');
                    }

                    // الحذف على دفعات لتفادي إشغال قاعدة البيانات
                    do {
                        $ids = DB::table('audit_logs')
                            ->where('created_at', '<=', $cutoff)
                            ->where('id', '<=', $maxId)
                            ->limit(1000)
                            ->pluck('id')
                            ->all();

                        if (!empty($ids)) {
                            $deletedCount += DB::table('audit_logs')->whereIn('id', $ids)->delete();
                        }
                    } while (!empty($ids));
                }
            }
        }

        // تنظيف جدول security_audit_logs القديم إن كان يحوي بيانات أقدم من 4 أشهر
        if (Schema::hasTable('security_audit_logs')) {
            $secQuery = DB::table('security_audit_logs')->where('created_at', '<=', $cutoff);
            $secCount = (int) $secQuery->count();
            if ($secCount > 0) {
                if (!$dryRun) {
                    $secQuery->delete();
                }
                $securityDeleted = $secCount;
            }
        }

        return [
            'deleted'               => $deletedCount,
            'security_logs_deleted' => $securityDeleted,
            'archive_file'          => $archiveFilename,
        ];
    }

    /**
     * مجلد حفظ أرشيفات CSV الربع سنوية لسجل العمليات (خاص وغير مكشوف للعامة).
     */
    public static function auditArchiveDirectory(): string
    {
        return storage_path('app' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::AUDIT_ARCHIVE_SUBDIR));
    }

    /**
     * قائمة ملفات أرشيف سجل العمليات CSV المحفوظة (من الأحدث للأقدم).
     *
     * @return array<int, array{filename: string, size_kb: float, created_at: string}>
     */
    public static function listAuditArchives(): array
    {
        $dir = self::auditArchiveDirectory();
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.csv') ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $result = [];
        foreach ($files as $file) {
            $result[] = [
                'filename'   => basename($file),
                'size_kb'    => round(filesize($file) / 1024, 1),
                'created_at' => date('Y/m/d H:i', filemtime($file)),
            ];
        }

        return $result;
    }

    /**
     * تشغيل التنظيف التلقائي مرة واحدة كل 24 ساعة في الخلفية بعد إرسال الاستجابة
     * (ضمان عمل التنظيف حتى في حال لم يُضبط Cron على السيرفر المحلي).
     */
    public static function schedulePassiveDailyCheck(): void
    {
        $cacheKey = 'mohe_data_retention_daily_checked';
        if (Cache::has($cacheKey)) {
            return;
        }

        Cache::put($cacheKey, true, now()->addHours(12));

        try {
            $lastRun = SiteSetting::get(self::LAST_RUN_SETTING_KEY);
            if ($lastRun && Carbon::parse($lastRun)->gt(now()->subHours(23))) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }

        app()->terminating(function () {
            try {
                self::runAll(false);
            } catch (\Throwable $e) {
                Log::warning('Passive daily data retention run failed: ' . $e->getMessage());
            }
        });
    }
}
