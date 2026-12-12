<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        if (!Schema::hasColumn('users', 'delegate_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('delegate_name')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'delegate_phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('delegate_phone', 20)->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'contact_email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('contact_email')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'landline_phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('landline_phone', 20)->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'university_address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('university_address')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'must_change_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('must_change_password')->default(false);
            });
        }

        if (!Schema::hasColumn('users', 'profile_completed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('profile_completed_at')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $columns = [
            'delegate_name',
            'delegate_phone',
            'contact_email',
            'landline_phone',
            'university_address',
            'must_change_password',
            'profile_completed_at',
        ];

        foreach ($columns as $col) {
            if (Schema::hasColumn('users', $col)) {
                Schema::table('users', function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }
};
