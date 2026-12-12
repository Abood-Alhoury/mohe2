<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * الأعمدة غير المستخدمة نهائياً (0 مراجع في الكود و0 صفوف في قاعدة البيانات) داخل جدول applications.
     *
     * @var array<int, string>
     */
    private array $deadApplicationColumns = [
        'custom_data',
        'workflow_stage',
        'payment_reference',
        'paid_fee_amount',
    ];

    /**
     * فهارس ميتة أو مكرّرة يتم إزالتها قبل حذف الأعمدة الميتة (متوافق مع SQLite وMySQL).
     *
     * @var array<string, array<int, string>>
     */
    private array $dropIndexMap = [
        'applications' => [
            'applications_workflow_stage_idx', // فهرس على عمود ميت
            'applications_status_idx',         // مكرّر: مغطّى ببداية الفهرس المركب (status, updated_at)
        ],
    ];

    /**
     * فهارس الأداء العالي والـ Covering Indexes (متوافقة 100% مع SQLite وMySQL/MariaDB).
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private array $addIndexMap = [
        'applications' => [
            // Covering Index لـ CandidateEligibilityService و scopeExcludeTransferredOut()
            'applications_cand_status_cancel_uni_idx' => ['candidate_id', 'status', 'cancelled_at', 'work_university_id'],
            // تسريع صفحة جدولة ومواعيد المقابلات (/admin/interviews)
            'applications_status_interview_idx'       => ['status', 'interview_date'],
            // تسريع فلاتر وتجميع (طلب جديد / ترقية / نقل) في لوحة الأدمن
            'applications_purpose_status_idx'         => ['application_purpose', 'status'],
            // تسريع فلاتر التقارير والمسار الأكاديمي
            'applications_reqtype_status_idx'         => ['request_type', 'status'],
            // فهارس المفاتيح الأجنبية للربط السريع
            'applications_service_type_idx'           => ['service_type_id'],
            'applications_user_id_idx'                => ['user_id'],
        ],
        'equivalence_profiles' => [
            // جدول المرشحين يمتلك مسبقاً فهرساً فريداً على national_id؛ نضيف فهرساً للاسم والجنسية
            'eq_profiles_full_name_idx'               => ['full_name'],
            'eq_profiles_nationality_idx'             => ['nationality_id'],
        ],
        'application_decisions' => [
            // تسريع البحث في الأرشيف برقم القرار أو بسنة الصدور
            'app_decisions_decision_no_idx'           => ['decision_no'],
            'app_decisions_decision_date_idx'         => ['decision_date'],
        ],
        'service_required_documents' => [
            // تسريع قراءة إعدادات المرفقات الديناميكية لكل معاملة
            'srd_service_active_sort_idx'             => ['service_type_id', 'is_active', 'sort_order'],
        ],
        'users' => [
            // تسريع شاشة حسابات الجامعات وتسجيل الدخول
            'users_role_active_idx'                   => ['role_id', 'is_active'],
            'users_university_id_idx'                 => ['university_id'],
        ],
    ];

    public function up(): void
    {
        // 1. إزالة الفهارس الميتة والمكرّرة أولاً (إلزامي قبل حذف الأعمدة في SQLite)
        foreach ($this->dropIndexMap as $tableName => $indexNames) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $existing = $this->getExistingIndexNames($tableName);
            foreach ($indexNames as $indexName) {
                if (in_array($indexName, $existing, true)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                        $table->dropIndex($indexName);
                    });
                }
            }
        }

        // 2. حذف الأعمدة الـ 4 الميتة من جدول applications بأمان (عموداً تلو الآخر لتوافق SQLite وMySQL)
        if (Schema::hasTable('applications')) {
            foreach ($this->deadApplicationColumns as $col) {
                if (Schema::hasColumn('applications', $col)) {
                    Schema::table('applications', function (Blueprint $table) use ($col) {
                        $table->dropColumn($col);
                    });
                }
            }
        }

        // 3. إنشاء الفهارس المركّبة وفهارس البحث والمفاتيح الأجنبية بأمان (Idempotent)
        foreach ($this->addIndexMap as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existing = $this->getExistingIndexNames($tableName);

            foreach ($indexes as $indexName => $columns) {
                if (in_array($indexName, $existing, true)) {
                    continue;
                }

                $allColumnsExist = true;
                foreach ($columns as $col) {
                    if (!Schema::hasColumn($tableName, $col)) {
                        $allColumnsExist = false;
                        break;
                    }
                }

                if (!$allColumnsExist) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            }
        }
    }

    public function down(): void
    {
        // 1. حذف الفهارس المضافة
        foreach ($this->addIndexMap as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $existing = $this->getExistingIndexNames($tableName);
            foreach (array_keys($indexes) as $indexName) {
                if (in_array($indexName, $existing, true)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                        $table->dropIndex($indexName);
                    });
                }
            }
        }

        // 2. إعادة الأعمدة المحذوفة عند التراجع
        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                if (!Schema::hasColumn('applications', 'custom_data')) {
                    $table->text('custom_data')->nullable();
                }
                if (!Schema::hasColumn('applications', 'payment_reference')) {
                    $table->string('payment_reference')->nullable();
                }
                if (!Schema::hasColumn('applications', 'paid_fee_amount')) {
                    $table->integer('paid_fee_amount')->nullable();
                }
                if (!Schema::hasColumn('applications', 'workflow_stage')) {
                    $table->string('workflow_stage')->nullable();
                }
            });

            $existing = $this->getExistingIndexNames('applications');
            if (!in_array('applications_status_idx', $existing, true)) {
                Schema::table('applications', function (Blueprint $table) {
                    $table->index(['status'], 'applications_status_idx');
                });
            }
            if (!in_array('applications_workflow_stage_idx', $existing, true)) {
                Schema::table('applications', function (Blueprint $table) {
                    $table->index(['workflow_stage'], 'applications_workflow_stage_idx');
                });
            }
        }
    }

    /**
     * استرجاع أسماء الفهارس الحالية بشكل آمن لكل من SQLite وMySQL/MariaDB.
     *
     * @return array<int, string>
     */
    private function getExistingIndexNames(string $tableName): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$tableName}')");
            return array_values(array_filter(array_map(fn ($r) => (string) ($r->name ?? ''), $rows)));
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $rows = DB::select("SHOW INDEX FROM `{$tableName}`");
            return array_values(array_unique(array_filter(array_map(fn ($r) => (string) ($r->Key_name ?? ''), $rows))));
        }

        return [];
    }
};
