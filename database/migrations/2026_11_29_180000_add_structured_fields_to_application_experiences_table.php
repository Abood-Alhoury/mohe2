<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_experiences', function (Blueprint $table) {
            if (!Schema::hasColumn('application_experiences', 'university_id')) {
                $table->unsignedBigInteger('university_id')->nullable()->after('education_id');
                $table->index('university_id');
            }
            if (!Schema::hasColumn('application_experiences', 'faculty')) {
                $table->string('faculty', 255)->nullable()->after('university_id');
            }
            if (!Schema::hasColumn('application_experiences', 'department')) {
                $table->string('department', 255)->nullable()->after('faculty');
            }
            if (!Schema::hasColumn('application_experiences', 'general_specialization')) {
                $table->string('general_specialization', 255)->nullable()->after('department');
            }
        });
    }

    public function down(): void
    {
        Schema::table('application_experiences', function (Blueprint $table) {
            $drop = [];
            foreach (['general_specialization', 'department', 'faculty', 'university_id'] as $col) {
                if (Schema::hasColumn('application_experiences', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
