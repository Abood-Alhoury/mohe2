<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * فهارس الأداء على الجداول التشغيلية الأساسية (متوافقة مع SQLite وMySQL).
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private array $indexMap = [
        'applications' => [
            'applications_status_idx'          => ['status'],
            'applications_work_uni_status_idx' => ['work_university_id', 'status'],
            'applications_candidate_id_idx'    => ['candidate_id'],
            'applications_parent_app_id_idx'   => ['parent_application_id'],
            'applications_status_updated_idx'  => ['status', 'updated_at'],
            'applications_workflow_stage_idx'  => ['workflow_stage'],
        ],
        'application_messages' => [
            'app_messages_app_created_idx'     => ['application_id', 'created_at'],
            'app_messages_read_sender_idx'     => ['is_read', 'sender_id', 'created_at'],
        ],
        'educations' => [
            'educations_app_level_idx'         => ['application_id', 'education_level_id'],
        ],
        'education_attachments' => [
            'edu_attachments_edu_type_idx'     => ['education_id', 'attachment_type_id'],
        ],
        'education_residences' => [
            'edu_residences_edu_id_idx'        => ['education_id'],
        ],
        'application_decisions' => [
            'app_decisions_app_created_idx'    => ['application_id', 'created_at'],
        ],
        'application_experiences' => [
            'app_experiences_app_id_idx'       => ['application_id'],
        ],
        'application_courses' => [
            'app_courses_app_id_idx'           => ['application_id'],
        ],
        'scientific_production_committees' => [
            'sp_committees_app_id_idx'         => ['application_id'],
        ],
        'scientific_production_evaluators' => [
            'sp_evaluators_app_comm_idx'       => ['application_id', 'committee_id'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexMap as $tableName => $indexes) {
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
        foreach ($this->indexMap as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existing = $this->getExistingIndexNames($tableName);

            foreach (array_keys($indexes) as $indexName) {
                if (!in_array($indexName, $existing, true)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                    $table->dropIndex($indexName);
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
