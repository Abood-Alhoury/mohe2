<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $theoTypeIds = DB::table('application_request_types')
            ->where('name', 'ماجستير خارجي - نظري')
            ->orWhere('id', 6)
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $targetApps = DB::table('applications')
            ->where(function ($q) use ($theoTypeIds) {
                if (!empty($theoTypeIds)) {
                    $q->whereIn('request_type', $theoTypeIds)
                      ->orWhereIn('request_type', array_map('strval', $theoTypeIds));
                }
                $q->orWhere('request_type', 'ماجستير خارجي - نظري')
                  ->orWhere('application_no', 'like', 'MA-FOR-TH-%');
            })
            ->get(['id', 'candidate_id']);

        $appIds = $targetApps->pluck('id')->all();
        $candidateIds = $targetApps->pluck('candidate_id')->filter()->unique()->values()->all();

        if (!empty($appIds)) {
            $edIds = DB::table('educations')->whereIn('application_id', $appIds)->pluck('id')->all();

            if (!empty($edIds)) {
                $filePaths = DB::table('education_attachments')
                    ->whereIn('education_id', $edIds)
                    ->pluck('file_path')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                DB::table('education_attachments')->whereIn('education_id', $edIds)->delete();

                if (Schema::hasTable('education_residences')) {
                    DB::table('education_residences')->whereIn('education_id', $edIds)->delete();
                }

                // حذف الملفات الفيزيائية غير المشتركة مع معاملات أخرى
                foreach ($filePaths as $fp) {
                    $stillUsed = DB::table('education_attachments')->where('file_path', $fp)->exists();
                    if (!$stillUsed && Storage::disk('public')->exists($fp)) {
                        Storage::disk('public')->delete($fp);
                    }
                }

                DB::table('educations')->whereIn('id', $edIds)->delete();
            }

            foreach (['application_experiences', 'application_messages', 'application_decisions', 'application_courses'] as $relTable) {
                if (Schema::hasTable($relTable)) {
                    DB::table($relTable)->whereIn('application_id', $appIds)->delete();
                }
            }

            DB::table('applications')->whereIn('id', $appIds)->delete();

            // حذف ملفات المرشحين اليتيمة التي كانت مرتبطة حصراً بمسودة الماجستير الخارجي النظري
            if (!empty($candidateIds) && Schema::hasTable('equivalence_profiles')) {
                foreach ($candidateIds as $cid) {
                    $hasOtherApps = DB::table('applications')->where('candidate_id', $cid)->exists();
                    if (!$hasOtherApps) {
                        DB::table('equivalence_profiles')->where('id', $cid)->delete();
                    }
                }
            }
        }

        // حذف نوع الطلب (ماجستير خارجي - نظري) من جدول أنواع الطلبات نهائياً
        if (Schema::hasTable('application_request_types')) {
            DB::table('application_request_types')
                ->where('name', 'ماجستير خارجي - نظري')
                ->orWhere('id', 6)
                ->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('application_request_types')) {
            $exists = DB::table('application_request_types')->where('id', 6)->exists();
            if (!$exists) {
                DB::table('application_request_types')->insert([
                    'id' => 6,
                    'name' => 'ماجستير خارجي - نظري',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
