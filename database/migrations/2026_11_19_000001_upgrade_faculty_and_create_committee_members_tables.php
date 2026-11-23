<?php

use App\Models\FacultyMember;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة عمود الفهرسة النصية العربية المطبّعة على جدول أعضاء الهيئة التدريسية
        if (!Schema::hasColumn('faculty_members', 'normalized_search_text')) {
            Schema::table('faculty_members', function (Blueprint $table) {
                $table->text('normalized_search_text')->nullable()->after('notes');
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    $table->index('normalized_search_text', 'faculty_members_norm_search_idx');
                }
            });
        }

        // تعبئة النص المطبّع لكافة السجلات الحالية (جامعة حماة وغيرها)
        $rows = DB::table('faculty_members')->get();
        foreach ($rows as $r) {
            $combined = implode(' ', array_filter([
                $r->university_name,
                $r->full_name,
                $r->faculty,
                $r->department,
                $r->specialization,
                $r->exact_specialization,
                $r->academic_rank,
                $r->current_status,
                $r->phone_raw,
                $r->national_id,
                $r->sham_cash_account,
            ]));

            DB::table('faculty_members')
                ->where('id', $r->id)
                ->update(['normalized_search_text' => FacultyMember::normalizeArabicText($combined)]);
        }

        // 2. إنشاء جدول ربط اللجان الهجين (أساسي / احتياطي / معتذر + سبب ترشيح الذكاء الاصطناعي)
        if (!Schema::hasTable('application_committee_members')) {
            Schema::create('application_committee_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
                $table->foreignId('committee_id')->nullable()->constrained('scientific_production_committees')->nullOnDelete();
                $table->foreignId('faculty_member_id')->constrained('faculty_members')->cascadeOnDelete();
                $table->string('role_type', 20)->default('primary')->index(); // primary | reserve | apologized
                $table->text('ai_reason')->nullable();
                $table->string('apology_reason')->nullable();
                $table->timestamps();

                $table->index(['application_id', 'role_type'], 'acm_app_role_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('application_committee_members');

        if (Schema::hasColumn('faculty_members', 'normalized_search_text')) {
            Schema::table('faculty_members', function (Blueprint $table) {
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    $table->dropIndex('faculty_members_norm_search_idx');
                }
                $table->dropColumn('normalized_search_text');
            });
        }
    }
};
