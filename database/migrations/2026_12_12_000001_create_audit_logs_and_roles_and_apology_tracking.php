<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إنشاء جدول سجل العمليات والرقابة الإدارية (Audit Logs)
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('user_name', 180)->nullable();
                $table->string('user_email', 180)->nullable();
                $table->string('user_role', 60)->nullable()->index();

                $table->string('action', 80)->index(); // created | updated | deleted | status_changed | login | logout | etc.
                $table->string('module', 80)->index(); // applications | committee | scientific_production | interviews | decisions | settings | users | auth | etc.

                $table->string('subject_type', 160)->nullable()->index();
                $table->unsignedBigInteger('subject_id')->nullable()->index();
                $table->unsignedBigInteger('application_id')->nullable()->index();
                $table->string('application_no', 100)->nullable()->index();

                $table->text('description');
                $table->longText('old_values')->nullable();
                $table->longText('new_values')->nullable();

                $table->string('http_method', 12)->nullable();
                $table->string('route_name', 160)->nullable();
                $table->string('url', 500)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 300)->nullable();

                $table->timestamps();

                $table->index(['module', 'created_at'], 'audit_logs_module_created_idx');
                $table->index(['user_id', 'created_at'], 'audit_logs_user_created_idx');
            });
        }

        // 2. إضافة صلاحية موظف قسم الإنتاج العلمي في جدول الأدوار
        if (Schema::hasTable('roles')) {
            $exists = DB::table('roles')->where('name', 'scientific_production')->exists();
            if (!$exists) {
                DB::table('roles')->insert([
                    'name'       => 'scientific_production',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 3. توسيع جدول application_committee_members لتوثيق قائمة الدكاترة المعتذرين بدقة
        if (Schema::hasTable('application_committee_members')) {
            Schema::table('application_committee_members', function (Blueprint $table) {
                if (!Schema::hasColumn('application_committee_members', 'evaluator_name_snapshot')) {
                    $table->string('evaluator_name_snapshot', 200)->nullable()->after('faculty_member_id');
                }
                if (!Schema::hasColumn('application_committee_members', 'evaluator_college_snapshot')) {
                    $table->string('evaluator_college_snapshot', 255)->nullable()->after('evaluator_name_snapshot');
                }
                if (!Schema::hasColumn('application_committee_members', 'slot_order')) {
                    $table->unsignedTinyInteger('slot_order')->nullable()->after('evaluator_college_snapshot');
                }
                if (!Schema::hasColumn('application_committee_members', 'replaced_by_member_id')) {
                    $table->unsignedBigInteger('replaced_by_member_id')->nullable()->after('apology_reason');
                }
                if (!Schema::hasColumn('application_committee_members', 'replaced_by_name')) {
                    $table->string('replaced_by_name', 200)->nullable()->after('replaced_by_member_id');
                }
                if (!Schema::hasColumn('application_committee_members', 'apologized_at')) {
                    $table->timestamp('apologized_at')->nullable()->after('replaced_by_name');
                }
                if (!Schema::hasColumn('application_committee_members', 'recorded_by')) {
                    $table->unsignedBigInteger('recorded_by')->nullable()->after('apologized_at');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        if (Schema::hasTable('application_committee_members')) {
            $cols = [
                'evaluator_name_snapshot',
                'evaluator_college_snapshot',
                'slot_order',
                'replaced_by_member_id',
                'replaced_by_name',
                'apologized_at',
                'recorded_by',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('application_committee_members', $c)));
            if (!empty($existing)) {
                Schema::table('application_committee_members', function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }
    }
};
