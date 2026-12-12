<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            if (!Schema::hasColumn('applications', 'interview_absences_count')) {
                $table->unsignedTinyInteger('interview_absences_count')->default(0)->after('interview_notes');
            }
            if (!Schema::hasColumn('applications', 'interview_absence_history')) {
                $table->json('interview_absence_history')->nullable()->after('interview_absences_count');
            }
            if (!Schema::hasColumn('applications', 'interview_last_result')) {
                $table->string('interview_last_result', 30)->nullable()->after('interview_absence_history');
            }
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            foreach (['interview_last_result', 'interview_absence_history', 'interview_absences_count'] as $col) {
                if (Schema::hasColumn('applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
