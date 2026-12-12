<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة عمود is_upgrade_only إلى جدول service_types وضبطه للماجستير الخارجي النظري فقط
        if (Schema::hasTable('service_types') && !Schema::hasColumn('service_types', 'is_upgrade_only')) {
            Schema::table('service_types', function (Blueprint $table) {
                $table->boolean('is_upgrade_only')->default(false)->after('is_active');
            });
        }

        if (Schema::hasTable('service_types')) {
            DB::table('service_types')
                ->where('code', 'master_external_theoretical')
                ->update(['is_upgrade_only' => true]);

            DB::table('service_types')
                ->where('code', '!=', 'master_external_theoretical')
                ->update(['is_upgrade_only' => false]);
        }

        // 2. إضافة أعمدة الترقية والنقل والإلغاء إلى جدول applications
        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                if (!Schema::hasColumn('applications', 'application_purpose')) {
                    $table->string('application_purpose', 32)->default('new')->after('request_type');
                }
                if (!Schema::hasColumn('applications', 'previous_service_code')) {
                    $table->string('previous_service_code', 64)->nullable()->after('parent_application_id');
                }
                if (!Schema::hasColumn('applications', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('rejection_reason');
                }
                if (!Schema::hasColumn('applications', 'cancellation_reason')) {
                    $table->string('cancellation_reason', 255)->nullable()->after('cancelled_at');
                }
            });
        }

        // 3. التأكد من وجود نوع الطلب «ماجستير خارجي - نظري» (المخصّص للترقية) وحالة «ملغى»
        if (Schema::hasTable('application_request_types')) {
            $exists = DB::table('application_request_types')
                ->where('name', 'ماجستير خارجي - نظري')
                ->exists();
            if (!$exists) {
                DB::table('application_request_types')->insert([
                    'name'       => 'ماجستير خارجي - نظري',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('application_statuses')) {
            $existsStatus = DB::table('application_statuses')
                ->where('name', 'ملغى')
                ->exists();
            if (!$existsStatus) {
                DB::table('application_statuses')->insert([
                    'name'       => 'ملغى',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_types') && Schema::hasColumn('service_types', 'is_upgrade_only')) {
            Schema::table('service_types', function (Blueprint $table) {
                $table->dropColumn('is_upgrade_only');
            });
        }

        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                foreach (['cancellation_reason', 'cancelled_at', 'previous_service_code', 'application_purpose'] as $col) {
                    if (Schema::hasColumn('applications', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
