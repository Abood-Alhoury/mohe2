<?php

use App\Models\LookupUniversity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة أعمدة التصنيف والبيانات المرجعية للجامعات السورية
        Schema::table('lookup_universities', function (Blueprint $table) {
            if (!Schema::hasColumn('lookup_universities', 'type')) {
                $table->string('type', 20)->default(LookupUniversity::TYPE_PRIVATE)->after('name')->index();
            }
            if (!Schema::hasColumn('lookup_universities', 'governorate')) {
                $table->string('governorate', 100)->nullable()->after('type');
            }
            if (!Schema::hasColumn('lookup_universities', 'established_year')) {
                $table->unsignedSmallInteger('established_year')->nullable()->after('governorate');
            }
            if (!Schema::hasColumn('lookup_universities', 'website')) {
                $table->string('website', 255)->nullable()->after('established_year');
            }
        });

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } elseif ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            DB::transaction(function () use ($driver) {
                $now = now();
                $syriaId = (int) (DB::table('lookup_countries')->where('name', 'سوريا')->value('id') ?: LookupUniversity::SYRIA_COUNTRY_ID);

                // 2. بناء خريطة الأسماء والأسماء البديلة -> المعرّف الجديد (1..45)
                $canonicalRows = [];
                $aliasToNewId = [];
                foreach (LookupUniversity::officialSyrianCatalog() as $entries) {
                    foreach ($entries as $entry) {
                        $canonicalRows[] = [
                            'id'               => $entry['id'],
                            'country_id'       => $syriaId,
                            'name'             => $entry['label'],
                            'type'             => $entry['type'],
                            'governorate'      => $entry['governorate'],
                            'established_year' => $entry['established_year'],
                            'website'          => $entry['website'],
                            'created_at'       => $now,
                            'updated_at'       => $now,
                        ];
                        $aliasToNewId[trim($entry['label'])] = $entry['id'];
                        foreach ($entry['aliases'] as $alias) {
                            $aliasToNewId[trim($alias)] = $entry['id'];
                        }
                    }
                }

                // 3. قراءة الجدول الحالي وبناء خريطة old_id => new_id و old_id => old_name
                $existingUnis = DB::table('lookup_universities')->get();
                $oldIdToNewId = [];
                $oldIdToName = [];
                foreach ($existingUnis as $u) {
                    $oldId = (int) $u->id;
                    $oldName = trim((string) $u->name);
                    $oldIdToName[$oldId] = $oldName;
                    if (isset($aliasToNewId[$oldName])) {
                        $oldIdToNewId[$oldId] = $aliasToNewId[$oldName];
                    }
                }

                // 4. حفظ أسماء الجامعات غير السورية في educations.university_other وتصفير university_id لأي مؤهل غير سوري أو غير مدرج ضمن الـ 45 جامعة سورية
                $educations = DB::table('educations')->whereNotNull('university_id')->get();
                foreach ($educations as $ed) {
                    $oldUniId = (int) $ed->university_id;
                    $isSyrianEdu = ($ed->country_id === null || (int) $ed->country_id === $syriaId);
                    $newUniId = $oldIdToNewId[$oldUniId] ?? null;

                    if (!$isSyrianEdu || $newUniId === null) {
                        $fallbackName = trim((string) ($ed->university_other ?? ''));
                        if ($fallbackName === '' && isset($oldIdToName[$oldUniId])) {
                            $fallbackName = $oldIdToName[$oldUniId];
                        }
                        DB::table('educations')
                            ->where('id', $ed->id)
                            ->update([
                                'university_id'    => null,
                                'university_other' => $fallbackName !== '' ? $fallbackName : null,
                            ]);
                    } else {
                        // نستخدم معرّف سالب مؤقت لمنع أي تداخل أثناء التحديث
                        DB::table('educations')
                            ->where('id', $ed->id)
                            ->update(['university_id' => -$newUniId]);
                    }
                }

                // 5. إعادة ربط بقية الجداول باستخدام معرّفات سالبة مؤقتة ثم عكسها
                $remapTable = function (string $tableName, string $column) use ($oldIdToNewId) {
                    if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, $column)) {
                        return;
                    }
                    $rows = DB::table($tableName)->whereNotNull($column)->select('id', $column)->get();
                    foreach ($rows as $row) {
                        $oldVal = (int) $row->{$column};
                        $newVal = $oldIdToNewId[$oldVal] ?? null;
                        DB::table($tableName)
                            ->where('id', $row->id)
                            ->update([$column => $newVal !== null ? -$newVal : null]);
                    }
                };

                $remapTable('users', 'university_id');
                $remapTable('applications', 'work_university_id');
                $remapTable('faculty_members', 'university_id');
                $remapTable('application_experiences', 'university_id');

                // 6. تفريغ جدول lookup_universities وإدراج الجامعات السورية الـ 45 فقط (1..9 حكومية، 10..45 خاصة)
                DB::table('lookup_universities')->delete();
                if ($driver === 'sqlite') {
                    DB::statement("DELETE FROM sqlite_sequence WHERE name = 'lookup_universities'");
                }
                DB::table('lookup_universities')->insert($canonicalRows);

                // 7. تحويل المعرّفات السالبة المؤقتة إلى المعرّفات الموجبة النهائية (1..45)
                $finalizeTable = function (string $tableName, string $column) {
                    if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, $column)) {
                        return;
                    }
                    DB::table($tableName)
                        ->where($column, '<', 0)
                        ->update([$column => DB::raw("ABS({$column})")]);
                };

                $finalizeTable('educations', 'university_id');
                $finalizeTable('users', 'university_id');
                $finalizeTable('applications', 'work_university_id');
                $finalizeTable('faculty_members', 'university_id');
                $finalizeTable('application_experiences', 'university_id');

                // توحيد نص الاسم في faculty_members مع الاسم الرسمي للجامعة (دمشق، حلب، اللاذقية، حمص، ...)
                if (Schema::hasTable('faculty_members') && Schema::hasColumn('faculty_members', 'university_name')) {
                    foreach ($canonicalRows as $cRow) {
                        DB::table('faculty_members')
                            ->where('university_id', $cRow['id'])
                            ->update(['university_name' => $cRow['name']]);
                    }
                }
            });
        } finally {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            } elseif ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }
    }

    public function down(): void
    {
        Schema::table('lookup_universities', function (Blueprint $table) {
            foreach (['website', 'established_year', 'governorate', 'type'] as $col) {
                if (Schema::hasColumn('lookup_universities', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
