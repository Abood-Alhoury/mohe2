<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scientific_production_evaluators', function (Blueprint $table) {
            if (!Schema::hasColumn('scientific_production_evaluators', 'sent_at')) {
                $table->date('sent_at')->nullable()->after('evaluator_college_snapshot');
            }
        });

        // تعبئة تاريخ الإرسال للبيانات الحالية من تاريخ قرار اللجنة أو تاريخ الإنشاء
        $evaluators = DB::table('scientific_production_evaluators')->get(['id', 'committee_id', 'created_at']);
        foreach ($evaluators as $ev) {
            $decisionDate = DB::table('scientific_production_committees')
                ->where('id', $ev->committee_id)
                ->value('decision_date');

            $sentDate = $decisionDate ?: substr((string) $ev->created_at, 0, 10) ?: date('Y-m-d');
            DB::table('scientific_production_evaluators')
                ->where('id', $ev->id)
                ->update(['sent_at' => $sentDate, 'deadline_exceeded' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('scientific_production_evaluators', function (Blueprint $table) {
            if (Schema::hasColumn('scientific_production_evaluators', 'sent_at')) {
                $table->dropColumn('sent_at');
            }
        });
    }
};
