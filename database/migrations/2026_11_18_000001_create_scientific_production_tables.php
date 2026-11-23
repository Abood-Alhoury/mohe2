<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculty_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->nullable()->constrained('lookup_universities')->nullOnDelete();
            $table->string('university_name')->index();
            $table->string('full_name')->index();
            $table->string('gender', 10)->default('ذكر'); // ذكر | أنثى
            $table->string('faculty')->nullable()->index();
            $table->string('department')->nullable();
            $table->string('specialization')->nullable()->index();
            $table->string('exact_specialization')->nullable()->index();
            $table->string('academic_rank')->nullable();
            $table->string('current_status')->nullable();
            $table->boolean('is_active_for_evaluation')->default(true)->index();
            $table->string('phone_raw')->nullable();
            $table->string('whatsapp_phone', 30)->nullable();
            $table->string('national_id', 50)->nullable()->unique();
            $table->string('sham_cash_account', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('scientific_production_committees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->unsignedTinyInteger('round_number')->default(1);
            $table->string('decision_no', 50);
            $table->date('decision_date');
            $table->string('numeral_style', 15)->default('english'); // english | indian
            $table->string('candidate_specialization');
            $table->string('status', 30)->default('pending'); // pending | approved | rejected | superseded
            $table->string('appeal_request_no', 100)->nullable();
            $table->date('appeal_request_date')->nullable();
            $table->string('appeal_file_path')->nullable();
            $table->string('signed_decision_file_path')->nullable();
            $table->string('generated_zip_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['application_id', 'round_number'], 'sp_comm_app_round_idx');
        });

        Schema::create('scientific_production_evaluators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_id')->constrained('scientific_production_committees')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->foreignId('faculty_member_id')->constrained('faculty_members')->restrictOnDelete();
            $table->unsignedTinyInteger('slot_order'); // 1, 2, 3
            $table->boolean('is_active_slot')->default(true)->index();
            $table->unsignedBigInteger('replaced_evaluator_id')->nullable();
            $table->string('evaluator_name_snapshot');
            $table->string('evaluator_college_snapshot');
            $table->string('status', 30)->default('pending')->index(); // pending | positive | negative | apologized
            $table->date('evaluated_at')->nullable();
            $table->boolean('deadline_exceeded')->default(false);
            $table->text('evaluation_notes')->nullable();
            $table->string('report_file_path')->nullable();
            $table->boolean('reward_eligible')->default(false)->index();
            $table->unsignedBigInteger('reward_amount')->default(300000);
            $table->string('reward_month', 7)->nullable()->index(); // YYYY-MM
            $table->string('payout_status', 20)->default('unpaid')->index(); // unpaid | paid
            $table->timestamp('paid_at')->nullable();
            $table->string('payout_reference')->nullable();
            $table->timestamps();
        });

        if (!Schema::hasColumn('applications', 'scientific_production_substatus')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->string('scientific_production_substatus', 40)->nullable()->after('scientific_production_notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('applications', 'scientific_production_substatus')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropColumn('scientific_production_substatus');
            });
        }
        Schema::dropIfExists('scientific_production_evaluators');
        Schema::dropIfExists('scientific_production_committees');
        Schema::dropIfExists('faculty_members');
    }
};
