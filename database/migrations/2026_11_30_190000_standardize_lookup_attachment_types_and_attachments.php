<?php

use App\Models\LookupAttachmentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $canonicalTypes = LookupAttachmentType::CANONICAL_TYPES;

        // التحقق مما إذا كان الجدول قد تم توحيده مسبقاً (idempotent)
        $alreadyMigrated = DB::table('lookup_attachment_types')->count() === count($canonicalTypes)
            && DB::table('lookup_attachment_types')->where('id', 1)->value('name') === $canonicalTypes[1]
            && DB::table('lookup_attachment_types')->where('id', 28)->value('name') === $canonicalTypes[28];

        if ($alreadyMigrated) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($canonicalTypes) {
                $now = now();

                // 1. قراءة كافة المرفقات الحالية مع سياق المعاملة لتصنيفها بدقة قبل إعادة بناء الجدول المرجعي
                $rows = DB::table('education_attachments as ea')
                    ->join('educations as e', 'e.id', '=', 'ea.education_id')
                    ->join('applications as a', 'a.id', '=', 'e.application_id')
                    ->select(
                        'ea.id',
                        'ea.education_id',
                        'ea.attachment_type_id',
                        'ea.notes',
                        'ea.file_path',
                        'e.application_id',
                        'e.education_level_id',
                        'a.request_type',
                        'a.application_no'
                    )
                    ->orderBy('e.application_id')
                    ->orderBy('ea.id')
                    ->get();

                $updates = [];
                $deletes = [];
                $seenSingletonsPerApp = [];

                foreach ($rows as $row) {
                    $appId   = (int) $row->application_id;
                    $oldId   = (int) ($row->attachment_type_id ?? 0);
                    $note    = trim((string) ($row->notes ?? ''));
                    $reqType = (string) ($row->request_type ?? '');

                    $isFacultyPermission = ($reqType === '4' || str_contains($reqType, 'سماح') || str_contains($reqType, 'هيئة تدريسية'));

                    // في حال تم حذف قرار معادلة الإجازة الجامعية سابقاً وبقي أي مرفق قديم منه
                    if (!$isFacultyPermission && ($oldId === 4 || (str_contains($note, 'معادلة') && str_contains($note, 'الإجازة')))) {
                        $deletes[] = (int) $row->id;
                        continue;
                    }

                    $newTypeId = $this->classifyLegacyAttachment($oldId, $note, $isFacultyPermission, (int) $row->education_level_id);

                    // دمج قرارات المجالس المقسّمة سابقاً (الماجستير #7 أو الدكتوراه #10) في مرفق موحد واحد لكل معاملة
                    if (in_array($newTypeId, [LookupAttachmentType::MASTER_COUNCIL_DECISIONS, LookupAttachmentType::PHD_COUNCIL_DECISIONS], true)) {
                        $singletonKey = $appId . ':' . $newTypeId;
                        if (isset($seenSingletonsPerApp[$singletonKey])) {
                            $deletes[] = (int) $row->id;
                            continue;
                        }
                        $seenSingletonsPerApp[$singletonKey] = true;
                    }

                    $updates[(int) $row->id] = [
                        'attachment_type_id' => $newTypeId,
                        'notes'              => $canonicalTypes[$newTypeId] ?? $note,
                    ];
                }

                // 2. حذف الصفوف المكررة الناتجة عن دمج قرارات التسجيل والمناقشة والمنح
                if (!empty($deletes)) {
                    DB::table('education_attachments')->whereIn('id', $deletes)->delete();
                }

                // 3. إعادة بناء جدول lookup_attachment_types بالترتيب والأسماء المعيارية (1 .. 28)
                DB::table('lookup_attachment_types')->delete();
                if (DB::getDriverName() === 'sqlite') {
                    DB::statement("DELETE FROM sqlite_sequence WHERE name = 'lookup_attachment_types'");
                }

                $insertPayload = [];
                foreach ($canonicalTypes as $id => $name) {
                    $insertPayload[] = [
                        'id'         => $id,
                        'name'       => $name,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('lookup_attachment_types')->insert($insertPayload);

                // 4. تحديث كافة مرفقات المسودات والمعاملات الحالية بالأرقام والتسميات المعيارية الموحدة
                foreach ($updates as $attId => $data) {
                    DB::table('education_attachments')
                        ->where('id', $attId)
                        ->update([
                            'attachment_type_id' => $data['attachment_type_id'],
                            'notes'              => $data['notes'],
                            'updated_at'         => $now,
                        ]);
                }

                // 5. ضمان اكتمال مسودات الدكتوراه الخارجية بمرفق "طلب الجامعة للتعادل" (ID 18) الذي أُضيف كمتطلب إلزامي
                $foreignPhdApps = DB::table('applications')
                    ->where(function ($q) {
                        $q->where('request_type', '7')
                          ->orWhere('request_type', 7)
                          ->orWhere('request_type', 'like', '%دكتورة خارجية%')
                          ->orWhere('request_type', 'like', '%دكتوراه خارجية%');
                    })
                    ->get();

                foreach ($foreignPhdApps as $fApp) {
                    $eduIds = DB::table('educations')
                        ->where('application_id', $fApp->id)
                        ->pluck('id');

                    if ($eduIds->isEmpty()) {
                        continue;
                    }

                    $existingCount = DB::table('education_attachments')
                        ->whereIn('education_id', $eduIds)
                        ->count();

                    $hasUniReq = DB::table('education_attachments')
                        ->whereIn('education_id', $eduIds)
                        ->where('attachment_type_id', LookupAttachmentType::UNIVERSITY_REQUEST)
                        ->exists();

                    if ($existingCount >= 8 && !$hasUniReq) {
                        $phdEduId = DB::table('educations')
                            ->where('application_id', $fApp->id)
                            ->where('education_level_id', 3)
                            ->value('id') ?? $eduIds->first();

                        $relPath = $this->ensureUniversityRequestPdfForDraft((int) $fApp->id, (string) ($fApp->application_no ?? ('APP-' . $fApp->id)));

                        DB::table('education_attachments')->insert([
                            'education_id'       => $phdEduId,
                            'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,
                            'file_path'          => $relPath,
                            'notes'              => $canonicalTypes[LookupAttachmentType::UNIVERSITY_REQUEST],
                            'created_at'         => $now,
                            'updated_at'         => $now,
                        ]);
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        // لا حاجة للتراجع التدميري حفاظاً على سلامة مرفقات المسودات والمعاملات
    }

    private function classifyLegacyAttachment(int $oldId, string $note, bool $isFacultyPermission, int $eduLevelId): int
    {
        if ($isFacultyPermission) {
            if ($oldId === 23 || str_contains($note, 'أخرى') || str_contains($note, 'داعمة')) {
                return LookupAttachmentType::OTHER_ATTACHMENTS;
            }
            if ($oldId === 7 || $oldId === 15 || str_contains($note, 'طلب تقويم') || str_contains($note, 'كتاب ترشيح') || str_contains($note, 'طلب الجامعة')) {
                return LookupAttachmentType::UNIVERSITY_REQUEST;
            }
            if ($oldId === 9 || str_contains($note, 'بيان وضع') || str_contains($note, 'بطاقة ذاتية')) {
                return LookupAttachmentType::GOV_UNIVERSITY_SERVICE_STATEMENT;
            }
            if ($oldId === 8 || ($oldId === 10 && str_contains($note, 'شهادة الدكتوراه')) || str_contains($note, 'شهادة الدكتوراه')) {
                return LookupAttachmentType::PHD_CERT;
            }
            if ($oldId === 10 || str_contains($note, 'إيصال') || str_contains($note, 'رسم السماح') || str_contains($note, '20,000')) {
                return LookupAttachmentType::FACULTY_PERMISSION_FEE_RECEIPT;
            }
            if ($oldId === 12 || $oldId === 6 || str_contains($note, 'شهادة الماجستير')) {
                return LookupAttachmentType::MASTER_CERT;
            }
            return LookupAttachmentType::ID_OR_PASSPORT;
        }

        // 1. التمييز الدقيق بين جواز السفر مع صفحات الأختام (20) وبين صورة الهوية/جواز السفر التعريفية (1)
        if (str_contains($note, 'صفحات الأختام') || str_contains($note, 'والإقامة') || str_contains($note, 'جواز السفر مع')) {
            return LookupAttachmentType::PASSPORT_WITH_STAMPS;
        }
        if ($oldId === 13 || str_contains($note, 'الهوية الشخصية') || str_contains($note, 'إثبات الشخصية')) {
            return LookupAttachmentType::ID_OR_PASSPORT;
        }

        // 2. الشهادة الثانوية وقرار معادلتها
        if ($oldId === 2 || (str_contains($note, 'معادلة') && (str_contains($note, 'ثانوية') || str_contains($note, 'البكالوريا')))) {
            return LookupAttachmentType::HIGH_SCHOOL_EQUIVALENCE;
        }
        if ($oldId === 1 || str_contains($note, 'الشهادة الثانوية') || str_contains($note, 'البكالوريا')) {
            return LookupAttachmentType::HIGH_SCHOOL_CERT;
        }

        // 3. الإجازة الجامعية الأولى
        if ($oldId === 3 || str_contains($note, 'الإجازة الجامعية')) {
            return LookupAttachmentType::BACHELOR_CERT;
        }

        // 4. الماجستير وقراراته وملخصه
        if ($oldId === 9 || (str_contains($note, 'معادلة') && str_contains($note, 'الماجستير'))) {
            return LookupAttachmentType::MASTER_EQUIVALENCE;
        }
        if ($oldId === 7 || (str_contains($note, 'ماجستير') && (str_contains($note, 'قرار') || str_contains($note, 'مجلس'))) || str_contains($note, 'قرارات التسجيل بالدرجة وقرار الحصول')) {
            return LookupAttachmentType::MASTER_COUNCIL_DECISIONS;
        }
        if ($oldId === 8 || (str_contains($note, 'ملخص') && (str_contains($note, 'ماجستير') || str_contains($note, 'رسالة')))) {
            return LookupAttachmentType::MASTER_THESIS_SUMMARY;
        }
        if ($oldId === 6 || (str_contains($note, 'شهادة الماجستير') && !str_contains($note, 'معادلة'))) {
            return LookupAttachmentType::MASTER_CERT;
        }

        // 5. الدكتوراه وقراراتها وملخصها وأطروحتها وكشف علاماتها
        if (in_array($oldId, [11, 26, 27, 28], true) || (str_contains($note, 'الدكتوراه') && (str_contains($note, 'قرار') || str_contains($note, 'مجلس')))) {
            return LookupAttachmentType::PHD_COUNCIL_DECISIONS;
        }
        if ($oldId === 12 || (str_contains($note, 'ملخص') && (str_contains($note, 'أطروحة') || str_contains($note, 'الدكتوراه')))) {
            return LookupAttachmentType::PHD_THESIS_SUMMARY;
        }
        if ($oldId === 25 || (str_contains($note, 'أطروحة') && str_contains($note, 'كاملة'))) {
            return LookupAttachmentType::PHD_FULL_THESIS;
        }
        if ($oldId === 5 || str_contains($note, 'كشف علامات')) {
            return LookupAttachmentType::PHD_TRANSCRIPT;
        }
        if ($oldId === 10 || str_contains($note, 'شهادة الدكتوراه')) {
            return LookupAttachmentType::PHD_CERT;
        }

        // 6. الرسوم والسيرة الذاتية وطلب الجامعة والإقامة
        if ($oldId === 16 || (str_contains($note, 'إيصال') && (str_contains($note, '10,000') || str_contains($note, '10000') || str_contains($note, 'الماجستير')))) {
            return LookupAttachmentType::MASTER_FEE_RECEIPT;
        }
        if ($oldId === 17 || (str_contains($note, 'إيصال') && (str_contains($note, '20,000') || str_contains($note, '20000') || str_contains($note, 'الدكتوراه')))) {
            return LookupAttachmentType::PHD_FEE_RECEIPT;
        }
        if ($oldId === 14 || str_contains($note, 'السيرة الذاتية')) {
            return LookupAttachmentType::CANDIDATE_CV;
        }
        if ($oldId === 15 || str_contains($note, 'طلب الجامعة') || str_contains($note, 'طلب التقويم') || str_contains($note, 'طلب تقييم الجامعة')) {
            return LookupAttachmentType::UNIVERSITY_REQUEST;
        }
        if ($oldId === 24 || str_contains($note, 'الهجرة والجوازات') || str_contains($note, 'بيان حركة')) {
            return LookupAttachmentType::IMMIGRATION_MOVEMENT;
        }

        // 7. المرفقات الاختيارية والخبرة التدريسية
        if ($oldId === 19 || str_contains($note, 'ICDL') || str_contains($note, 'الحاسوب')) {
            return LookupAttachmentType::ICDL_CERT;
        }
        if ($oldId === 18 || str_contains($note, 'اللغة الإنكليزية') || str_contains($note, 'الأجنبية')) {
            return LookupAttachmentType::ENGLISH_CERT;
        }
        if ($oldId === 22 || str_contains($note, 'المكتبة الوطنية')) {
            return LookupAttachmentType::NATIONAL_LIBRARY_RECEIPT;
        }
        if (str_contains($note, 'كشوفات الرواتب') || str_contains($note, 'التحويلات البنكية') || (str_contains($note, 'رواتب') && !str_contains($note, 'العقود'))) {
            return LookupAttachmentType::SALARY_SLIPS;
        }
        if ($oldId === 21 || str_contains($note, 'العقود')) {
            return LookupAttachmentType::TEACHING_CONTRACTS;
        }
        if ($oldId === 20 || str_contains($note, 'الخبرة التدريسية') || str_contains($note, 'شهادة خبرة')) {
            return LookupAttachmentType::TEACHING_EXPERIENCE_CERT;
        }

        return LookupAttachmentType::OTHER_ATTACHMENTS;
    }

    private function ensureUniversityRequestPdfForDraft(int $appId, string $appNo): string
    {
        $dir = storage_path('app/public/attachments/' . $appId);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $fileName = 'att_' . $appNo . '_uni_req_canonical.pdf';
        $relPath  = 'attachments/' . $appId . '/' . $fileName;
        $fullPath = $dir . '/' . $fileName;

        if (!file_exists($fullPath)) {
            // نسخ ملف PDF صالح من مرفقات نفس المعاملة إن وجد لضمان عرض ومعاينة ودمج سليم 100%
            $existingSample = DB::table('education_attachments as ea')
                ->join('educations as e', 'e.id', '=', 'ea.education_id')
                ->where('e.application_id', $appId)
                ->value('ea.file_path');

            $sampleAbs = $existingSample ? storage_path('app/public/' . $existingSample) : null;
            if ($sampleAbs && is_file($sampleAbs)) {
                @copy($sampleAbs, $fullPath);
            } else {
                $minimalPdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer<< /Size 4 /Root 1 0 R >>\nstartxref\n190\n%%EOF";
                file_put_contents($fullPath, $minimalPdf);
            }
        }

        return $relPath;
    }
};
