<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('applications', 'custom_fields_data')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->json('custom_fields_data')->nullable()->after('rejection_reason');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('applications', 'custom_fields_data')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropColumn('custom_fields_data');
            });
        }
    }
};
