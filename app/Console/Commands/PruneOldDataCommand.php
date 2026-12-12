<?php

namespace App\Console\Commands;

use App\Services\DataRetentionService;
use Illuminate\Console\Command;

class PruneOldDataCommand extends Command
{
    protected $signature = 'app:prune-old-data {--dry-run : معاينة عدد السجلات المشمولة بالتنظيف دون حذفها فعلياً}';

    protected $description = 'التنظيف التلقائي للبيانات القديمة (المحادثات المؤرشفة، سجل العمليات الربع سنوي مع CSV، الإشعارات المقروءة، والمسودات المهملة)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('وضع المعاينة (Dry Run) — لن يتم حذف أي بيانات فعلياً.');
        }

        $summary = DataRetentionService::runAll($dryRun);

        $this->info('نتيجة تشغيل سياسة التنظيف التلقائي (' . $summary['executed_at'] . '):');
        $this->table(
            ['البند', 'المدة المعتمدة', 'النتيجة'],
            [
                [
                    'محادثات المعاملات المؤرشفة',
                    DataRetentionService::ARCHIVED_MESSAGES_DAYS . ' يوماً بعد الأرشفة',
                    $summary['archived_messages']['messages_deleted'] . ' رسالة (' . $summary['archived_messages']['applications_cleaned'] . ' معاملة)'
                        . ($summary['archived_messages']['orphan_messages_deleted'] > 0
                            ? ' + ' . $summary['archived_messages']['orphan_messages_deleted'] . ' رسالة يتيمة'
                            : ''),
                ],
                [
                    'سجل العمليات (Audit Logs)',
                    DataRetentionService::AUDIT_LOGS_MONTHS . ' أشهر (ربع سنوي + CSV)',
                    $summary['audit_logs']['deleted'] . ' سجل'
                        . ($summary['audit_logs']['archive_file'] ? ' — ملف CSV: ' . $summary['audit_logs']['archive_file'] : ''),
                ],
                [
                    'الإشعارات التلقائية المقروءة',
                    DataRetentionService::READ_NOTIFICATIONS_DAYS . ' يوماً',
                    $summary['read_notifications']['deleted'] . ' إشعار',
                ],
                [
                    'المسودات المهملة وملفاتها',
                    DataRetentionService::ABANDONED_DRAFTS_DAYS . ' يوماً دون تعديل',
                    $summary['abandoned_drafts']['drafts_deleted'] . ' مسودة (' . $summary['abandoned_drafts']['files_deleted'] . ' ملف)',
                ],
                [
                    'الملفات اليتيمة على القرص',
                    'أقدم من ' . DataRetentionService::ORPHAN_FILES_MIN_AGE_DAYS . ' أيام وغير مرتبطة بمعاملة',
                    $summary['orphan_files']['files_deleted'] . ' ملف (' . $summary['orphan_files']['freed_kb'] . ' KB)',
                ],
            ]
        );

        return self::SUCCESS;
    }
}
